"""
mmdb_lite.py - a small read-only reader for MaxMind DB (.mmdb) files, v1.6.1-p61.

Enough of the MaxMind DB 2.0 format to look up an IP address in the free
DB-IP "IP to City Lite" database (used by scripts/visitor-stats.py), so the
station needs no extra package. Spec: https://maxmind.github.io/MaxMind-DB/

    r = Reader('/var/lib/bpq-dashboard/geo/dbip-city-lite.mmdb')
    r.get('8.8.8.8')   -> dict or None
"""
import ipaddress
import mmap
import struct

_META = b'\xab\xcd\xefMaxMind.com'


class Reader:
    def __init__(self, path):
        self._f = open(path, 'rb')
        self._buf = mmap.mmap(self._f.fileno(), 0, access=mmap.ACCESS_READ)
        i = self._buf.rfind(_META, max(0, len(self._buf) - 128 * 1024))
        if i < 0:
            raise ValueError('%s is not a MaxMind DB file' % path)
        m_start = i + len(_META)
        self.metadata, _ = self._decode(m_start, m_start)
        self.node_count = int(self.metadata['node_count'])
        self.record_size = int(self.metadata['record_size'])
        if self.record_size not in (24, 28, 32):
            raise ValueError('unsupported record size %d' % self.record_size)
        self.ip_version = int(self.metadata.get('ip_version', 6))
        self._node_bytes = self.record_size // 4        # two records per node
        self._tree_size = self.node_count * self._node_bytes
        self._data = self._tree_size + 16
        self._ipv4_start = None
        self._cache = {}

    def close(self):
        try:
            self._buf.close()
        finally:
            self._f.close()

    # -- search tree --------------------------------------------------------
    def _record(self, node, bit):
        b = self._buf
        o = node * self._node_bytes
        rs = self.record_size
        if rs == 24:
            o += bit * 3
            return (b[o] << 16) | (b[o + 1] << 8) | b[o + 2]
        if rs == 28:
            if bit == 0:
                return ((b[o + 3] & 0xF0) << 20) | (b[o] << 16) | (b[o + 1] << 8) | b[o + 2]
            return ((b[o + 3] & 0x0F) << 24) | (b[o + 4] << 16) | (b[o + 5] << 8) | b[o + 6]
        o += bit * 4
        return struct.unpack_from('>I', b, o)[0]

    def _v4_start(self):
        if self._ipv4_start is None:
            node = 0
            if self.ip_version == 6:
                for _ in range(96):
                    if node >= self.node_count:
                        break
                    node = self._record(node, 0)
            self._ipv4_start = node
        return self._ipv4_start

    def get(self, ip):
        addr = ipaddress.ip_address(ip)
        packed = addr.packed
        if addr.version == 4:
            node = self._v4_start()
        else:
            if self.ip_version == 4:
                return None
            node = 0
        bits = len(packed) * 8
        for i in range(bits):
            if node >= self.node_count:
                break
            bit = (packed[i >> 3] >> (7 - (i & 7))) & 1
            node = self._record(node, bit)
        if node == self.node_count:
            return None
        if node < self.node_count:
            raise ValueError('invalid search tree')
        off = node - self.node_count - 16
        if off in self._cache:
            return self._cache[off]
        val, _ = self._decode(self._data + off, self._data)
        if len(self._cache) < 20000:
            self._cache[off] = val
        return val

    # -- data section -------------------------------------------------------
    def _size(self, ctrl, o):
        size = ctrl & 0x1F
        b = self._buf
        if size < 29:
            return size, o
        if size == 29:
            return 29 + b[o], o + 1
        if size == 30:
            return 285 + ((b[o] << 8) | b[o + 1]), o + 2
        return 65821 + ((b[o] << 16) | (b[o + 1] << 8) | b[o + 2]), o + 3

    def _decode(self, o, base):
        b = self._buf
        ctrl = b[o]
        o += 1
        t = ctrl >> 5
        if t == 1:                                   # pointer
            ss = (ctrl >> 3) & 3
            v = ctrl & 7
            if ss == 0:
                p = (v << 8) | b[o]; o += 1
            elif ss == 1:
                p = ((v << 16) | (b[o] << 8) | b[o + 1]) + 2048; o += 2
            elif ss == 2:
                p = ((v << 24) | (b[o] << 16) | (b[o + 1] << 8) | b[o + 2]) + 526336; o += 3
            else:
                p = struct.unpack_from('>I', b, o)[0]; o += 4
            val, _ = self._decode(base + p, base)
            return val, o
        if t == 0:                                   # extended type
            t = 7 + b[o]
            o += 1
        size, o = self._size(ctrl, o)
        if t == 2:                                   # UTF-8 string
            return b[o:o + size].decode('utf-8', 'replace'), o + size
        if t == 3:                                   # double
            return struct.unpack_from('>d', b, o)[0], o + 8
        if t == 4:                                   # bytes
            return bytes(b[o:o + size]), o + size
        if t in (5, 6, 9, 10):                       # unsigned ints
            return int.from_bytes(b[o:o + size], 'big'), o + size
        if t == 8:                                   # int32
            v = int.from_bytes(b[o:o + size], 'big')
            if size == 4 and v & 0x80000000:
                v -= 1 << 32
            return v, o + size
        if t == 7:                                   # map
            d = {}
            for _ in range(size):
                k, o = self._decode(o, base)
                v, o = self._decode(o, base)
                d[k] = v
            return d, o
        if t == 11:                                  # array
            a = []
            for _ in range(size):
                v, o = self._decode(o, base)
                a.append(v)
            return a, o
        if t == 14:                                  # boolean (value in size)
            return bool(size), o
        if t == 15:                                  # float
            return struct.unpack_from('>f', b, o)[0], o + 4
        if t in (12, 13):                            # cache container / end marker
            return None, o
        raise ValueError('unknown MMDB data type %d' % t)


def place(rec):
    """City, region, country code, lat, lon from a DB-IP / GeoLite2-style record."""
    if not isinstance(rec, dict):
        return None
    def name(x):
        if isinstance(x, dict):
            n = x.get('names')
            if isinstance(n, dict):
                return n.get('en') or next(iter(n.values()), '')
        return ''
    city = name(rec.get('city')) or str(rec.get('city', '') if isinstance(rec.get('city'), str) else '')
    subs = rec.get('subdivisions') or []
    region = name(subs[0]) if subs and isinstance(subs, list) else str(rec.get('state1', '') or '')
    country = ''
    c = rec.get('country')
    if isinstance(c, dict):
        country = c.get('iso_code', '') or ''
    country = country or str(rec.get('country_code', '') or '')
    loc = rec.get('location') if isinstance(rec.get('location'), dict) else rec
    lat, lon = loc.get('latitude'), loc.get('longitude')
    try:
        lat = round(float(lat), 2); lon = round(float(lon), 2)
    except (TypeError, ValueError):
        lat = lon = None
    return {'city': city[:96], 'region': region[:64], 'country': country[:2].upper(), 'lat': lat, 'lon': lon}
