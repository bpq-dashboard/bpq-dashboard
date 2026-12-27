import os
import sys
import poplib
import socket
import sqlite3
import subprocess
import configparser
import tkinter as tk
from tkinter import ttk, filedialog, messagebox

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
CONFIG_FILE = os.path.join(BASE_DIR, "gwconfig.ini")


class GatewaySetupGUI(tk.Tk):
    def __init__(self):
        super().__init__()
        self.title("BPQ <-> VarAC Gateway Configurator & Log Monitor")
        self.geometry("780x790")
        self.resizable(True, True)
        self.configure(bg="#f5f5f5")

        style = ttk.Style(self)
        style.theme_use("clam")
        style.configure("TFrame", background="#f5f5f5")
        style.configure("TNotebook", background="#f5f5f5")
        style.configure("TNotebook.Tab", font=("Segoe UI", 10, "bold"), padding=[12, 6])
        style.configure("TLabelframe", background="#f5f5f5", foreground="#111111", font=("Segoe UI", 10, "bold"))
        style.configure("TLabelframe.Label", background="#f5f5f5", foreground="#111111")
        style.configure("TLabel", background="#f5f5f5", foreground="#111111", font=("Segoe UI", 10))
        style.configure("TCheckbutton", background="#f5f5f5", foreground="#111111", font=("Segoe UI", 10))
        style.configure("TButton", font=("Segoe UI", 10))

        self.vars = {
            "callsign": tk.StringVar(value="N0CALL"),
            "sync_interval": tk.StringVar(value="300"),
            "max_bytes": tk.StringVar(value="5000"),
            "log_file": tk.StringVar(value="gateway.log"),
            "db_paths": tk.StringVar(value=r"C:\VarAC\VarAC.db"),
            "telnet_host": tk.StringVar(value="127.0.0.1"),
            "telnet_port": tk.StringVar(value="8015"),
            "telnet_pass": tk.StringVar(value=""),
            "connect_cmd": tk.StringVar(value="C 2 MYBBS"),
            "pop3_host": tk.StringVar(value="127.0.0.1"),
            "pop3_port": tk.StringVar(value="110"),
            "pop3_user": tk.StringVar(value="N0CALL"),
            "pop3_pass": tk.StringVar(value=""),
            "pop3_timeout": tk.StringVar(value="10"),
            "enable_bcast": tk.BooleanVar(value=False),   # 1.0.4: off by default
            "bcast_cmd": tk.StringVar(value="SB VARNET@TPRFN"),
        }

        # Live log tailing state
        self.log_offset = 0
        self.active_log_path = None
        self.tail_paused = False
        self.auto_scroll = tk.BooleanVar(value=True)
        self.filter_traffic_only = tk.BooleanVar(value=False)

        self._build_ui()
        self._load_existing_config()
        self._poll_log_file()

    def _build_ui(self):
        container = ttk.Frame(self, padding=10)
        container.pack(fill=tk.BOTH, expand=True)

        self.notebook = ttk.Notebook(container)
        self.notebook.pack(fill=tk.BOTH, expand=True)

        self.tab_config = ttk.Frame(self.notebook, padding=10)
        self.tab_log = ttk.Frame(self.notebook, padding=10)

        self.notebook.add(self.tab_config, text="  Gateway Configuration  ")
        self.notebook.add(self.tab_log, text="  Live Gateway Log  ")

        self._build_config_tab(self.tab_config)
        self._build_log_tab(self.tab_log)

    # ==================== TAB 1: CONFIGURATION ====================

    def _build_config_tab(self, parent):
        # 1. Station & General
        f_station = ttk.LabelFrame(parent, text="1. Station & Gateway Limits", padding=8)
        f_station.pack(fill=tk.X, pady=(0, 6))
        self._add_row(f_station, 0, "Station Callsign:", self.vars["callsign"], "Your callsign (must match BPQ USER=)")
        self._add_row(f_station, 1, "Sync Interval (sec):", self.vars["sync_interval"], "Polling cycle (default: 300)")
        self._add_row(f_station, 2, "Max Message Bytes:", self.vars["max_bytes"], "Truncate messages over this byte limit (default: 5000)")
        self._add_row(f_station, 3, "Log File Path:", self.vars["log_file"], "Auto-rotates at 2 MB (default: gateway.log)")

        # 2. VarAC Database
        f_varac = ttk.LabelFrame(parent, text="2. VarAC SQLite Database(s)", padding=8)
        f_varac.pack(fill=tk.X, pady=(0, 6))
        ttk.Label(f_varac, text="VarAC.db Path(s):").grid(row=0, column=0, sticky="w", pady=3)
        entry_db = ttk.Entry(f_varac, textvariable=self.vars["db_paths"], width=44)
        entry_db.grid(row=0, column=1, sticky="ew", padx=6, pady=3)
        ttk.Button(f_varac, text="Browse...", command=self._browse_db).grid(row=0, column=2, padx=2, pady=3)
        ttk.Label(
            f_varac,
            text="Separate multiple VarAC.db files with commas (for multi-rig setups).",
            foreground="#444444",
            font=("Segoe UI", 9),
        ).grid(row=1, column=1, columnspan=2, sticky="w", padx=6)
        f_varac.columnconfigure(1, weight=1)

        # 3. Telnet Node
        f_telnet = ttk.LabelFrame(parent, text="3. LinBPQ / BPQ32 Telnet Node (VarAC -> Packet)", padding=8)
        f_telnet.pack(fill=tk.X, pady=(0, 6))
        self._add_row(f_telnet, 0, "BPQ Host / IP:", self.vars["telnet_host"], "127.0.0.1 or LAN IP of BPQ node")
        self._add_row(f_telnet, 1, "Telnet TCP Port:", self.vars["telnet_port"], "TCPPORT from bpq32.cfg (e.g., 8010 or 8015)")
        self._add_row(f_telnet, 2, "Telnet Password:", self.vars["telnet_pass"], "Password from BPQ USER= line", show="*")  # prepublish-ok: a masked entry field
        self._add_row(f_telnet, 3, "Connect BBS Cmd:", self.vars["connect_cmd"], "Node command to enter BBS (e.g., BBS or C 2 MYBBS)")

        # 4. POP3 Server
        f_pop3 = ttk.LabelFrame(parent, text="4. BPQ Mail POP3 Server (Packet -> VarAC)", padding=8)
        f_pop3.pack(fill=tk.X, pady=(0, 6))
        self._add_row(f_pop3, 0, "POP3 Host / IP:", self.vars["pop3_host"], "127.0.0.1 or LAN IP of BPQ Mail")
        self._add_row(f_pop3, 1, "POP3 Port:", self.vars["pop3_port"], "POP3PORT in BPQ Mail (default: 110)")
        self._add_row(f_pop3, 2, "POP3 Username:", self.vars["pop3_user"], "BBS user callsign (e.g., N0CALL)")
        self._add_row(f_pop3, 3, "POP3 Password:", self.vars["pop3_pass"], "BBS user password", show="*")  # prepublish-ok: a masked entry field

        # 5. TPRFN Network Range-Extension Broadcast
        f_tprfn = ttk.LabelFrame(parent, text="5. TPRFN Network VarAC Range-Extension (SB VARNET@TPRFN)", padding=8)
        f_tprfn.pack(fill=tk.X, pady=(0, 8))
        ttk.Checkbutton(
            f_tprfn,
            text="Enable VARNET:<CALLSIGN> network bulletins (only once your hub forwards VARNET to the other gateways)",
            variable=self.vars["enable_bcast"],
        ).grid(row=0, column=0, columnspan=3, sticky="w", pady=(0, 4))
        self._add_row(
            f_tprfn,
            1,
            "Outbound Bulletin Cmd:",
            self.vars["bcast_cmd"],
            "Bulletin command (default: SB VARNET@TPRFN; name up to 6 characters)",
        )

        # Action Buttons
        btn_frame = ttk.Frame(parent)
        btn_frame.pack(fill=tk.X, pady=(4, 0))
        ttk.Button(btn_frame, text="Test Connections & DB", command=self._test_connections).pack(side=tk.LEFT, padx=(0, 8))
        ttk.Button(btn_frame, text="Save gwconfig.ini", command=self._save_config).pack(side=tk.RIGHT)

    def _add_row(self, parent, row, label_text, var, hint="", show=None):
        ttk.Label(parent, text=label_text).grid(row=row, column=0, sticky="w", pady=2)
        entry = ttk.Entry(parent, textvariable=var, width=28, show=show if show else "")
        entry.grid(row=row, column=1, sticky="ew", padx=6, pady=2)
        if hint:
            ttk.Label(parent, text=hint, foreground="#444444", font=("Segoe UI", 9)).grid(row=row, column=2, sticky="w", padx=4)
        parent.columnconfigure(1, weight=1)

    def _browse_db(self):
        path = filedialog.askopenfilename(
            title="Select VarAC.db SQLite Database",
            filetypes=[("SQLite Database", "*.db"), ("All Files", "*.*")],
        )
        if path:
            current = self.vars["db_paths"].get().strip()
            if current and current != r"C:\VarAC\VarAC.db" and path not in current:
                if messagebox.askyesno("Add or Replace?", "Append this database to your existing list?\n(Click 'No' to replace)"):
                    self.vars["db_paths"].set(f"{current}, {path}")
                    return
            self.vars["db_paths"].set(path)

    # ==================== TAB 2: LIVE LOG MONITOR ====================

    def _build_log_tab(self, parent):
        top_bar = ttk.Frame(parent)
        top_bar.pack(fill=tk.X, pady=(0, 6))

        self.lbl_log_status = ttk.Label(top_bar, text="Watching: gateway.log", font=("Segoe UI", 9, "bold"))
        self.lbl_log_status.pack(side=tk.LEFT)

        ttk.Checkbutton(
            top_bar,
            text="Traffic Events Only",
            variable=self.filter_traffic_only,
            command=self._reload_full_log,
        ).pack(side=tk.RIGHT, padx=(8, 0))

        ttk.Checkbutton(
            top_bar,
            text="Auto-scroll",
            variable=self.auto_scroll,
        ).pack(side=tk.RIGHT, padx=(8, 0))

        text_frame = ttk.Frame(parent)
        text_frame.pack(fill=tk.BOTH, expand=True)

        y_scroll = ttk.Scrollbar(text_frame, orient=tk.VERTICAL)
        x_scroll = ttk.Scrollbar(text_frame, orient=tk.HORIZONTAL)

        self.log_text = tk.Text(
            text_frame,
            wrap=tk.NONE,
            font=("Consolas", 10),
            bg="#ffffff",
            fg="#111111",
            insertbackground="#111111",
            state=tk.DISABLED,
            yscrollcommand=y_scroll.set,
            xscrollcommand=x_scroll.set,
            padx=8,
            pady=8,
        )

        y_scroll.config(command=self.log_text.yview)
        x_scroll.config(command=self.log_text.xview)

        y_scroll.pack(side=tk.RIGHT, fill=tk.Y)
        x_scroll.pack(side=tk.BOTTOM, fill=tk.X)
        self.log_text.pack(side=tk.LEFT, fill=tk.BOTH, expand=True)

        self.log_text.tag_configure("success", foreground="#0b6e27", background="#eaf8ee", font=("Consolas", 10, "bold"))
        self.log_text.tag_configure("error", foreground="#b00020", background="#fdecea", font=("Consolas", 10, "bold"))
        self.log_text.tag_configure("warning", foreground="#8a5300", background="#fff8e6")
        self.log_text.tag_configure("traffic", foreground="#0d47a1", font=("Consolas", 10, "bold"))
        self.log_text.tag_configure("normal", foreground="#1a1a1a")

        self.log_menu = tk.Menu(self, tearoff=0)
        self.log_menu.add_command(label="Copy Selected", command=self._copy_selected_log)
        self.log_menu.add_command(label="Select All", command=self._select_all_log)
        self.log_text.bind("<Button-3>", self._show_log_context_menu)

        bottom_bar = ttk.Frame(parent)
        bottom_bar.pack(fill=tk.X, pady=(8, 0))

        self.btn_pause = ttk.Button(bottom_bar, text="Pause Tailing", command=self._toggle_pause)
        self.btn_pause.pack(side=tk.LEFT, padx=(0, 6))

        ttk.Button(bottom_bar, text="Clear Display", command=self._clear_log_display).pack(side=tk.LEFT, padx=(0, 6))
        ttk.Button(bottom_bar, text="Reload Full Log", command=self._reload_full_log).pack(side=tk.LEFT, padx=(0, 6))
        ttk.Button(bottom_bar, text="Open in External Editor", command=self._open_external_log).pack(side=tk.RIGHT)

    def _resolve_log_path(self):
        raw = self.vars["log_file"].get().strip() or "gateway.log"
        return raw if os.path.isabs(raw) else os.path.join(BASE_DIR, raw)

    def _classify_line(self, line):
        upper = line.upper()
        if "[SUCCESS]" in upper:
            return "success"
        if "[ERROR]" in upper or "FAILURE" in upper or "FAILED" in upper:
            return "error"
        if "[WARNING]" in upper:
            return "warning"
        if "TARGET LOCKED!" in upper or "PROCESSING TARGET MESSAGE" in upper:
            return "traffic"
        return "normal"

    def _is_traffic_relevant(self, line):
        upper = line.upper()
        keywords = ("[SUCCESS]", "[ERROR]", "[WARNING]", "TARGET LOCKED", "PROCESSING TARGET", "SYNCHRONIZED MESSAGE", "SKIPPING ALREADY-PROCESSED")
        return any(k in upper for k in keywords)

    def _append_log_lines(self, lines):
        if not lines:
            return
        self.log_text.configure(state=tk.NORMAL)
        for line in lines:
            if self.filter_traffic_only.get() and not self._is_traffic_relevant(line):
                continue
            tag = self._classify_line(line)
            self.log_text.insert(tk.END, line, tag)
        if self.auto_scroll.get():
            self.log_text.see(tk.END)
        self.log_text.configure(state=tk.DISABLED)

    def _poll_log_file(self):
        log_path = self._resolve_log_path()

        if log_path != self.active_log_path:
            self.active_log_path = log_path
            self.log_offset = 0
            self._clear_log_display()

        if not self.tail_paused:
            if os.path.exists(log_path):
                try:
                    file_size = os.path.getsize(log_path)
                    if file_size < self.log_offset:
                        self.log_offset = 0
                        self._clear_log_display()

                    if file_size > self.log_offset:
                        with open(log_path, "r", encoding="utf-8", errors="replace") as f:
                            f.seek(self.log_offset)
                            new_lines = f.readlines()
                            self.log_offset = f.tell()
                        self._append_log_lines(new_lines)

                    self.lbl_log_status.config(text=f"Watching (Live): {log_path}")
                except Exception as e:
                    self.lbl_log_status.config(text=f"Log read error: {e}")
            else:
                self.lbl_log_status.config(text=f"Waiting for log file to be created: {log_path}")

        self.after(1000, self._poll_log_file)

    def _toggle_pause(self):
        self.tail_paused = not self.tail_paused
        if self.tail_paused:
            self.btn_pause.config(text="Resume Tailing")
            self.lbl_log_status.config(text=f"Paused: {self._resolve_log_path()}")
        else:
            self.btn_pause.config(text="Pause Tailing")

    def _clear_log_display(self):
        self.log_text.configure(state=tk.NORMAL)
        self.log_text.delete("1.0", tk.END)
        self.log_text.configure(state=tk.DISABLED)

    def _reload_full_log(self):
        self._clear_log_display()
        self.log_offset = 0
        log_path = self._resolve_log_path()
        if os.path.exists(log_path):
            with open(log_path, "r", encoding="utf-8", errors="replace") as f:
                lines = f.readlines()
                self.log_offset = f.tell()
            self._append_log_lines(lines)

    def _open_external_log(self):
        log_path = self._resolve_log_path()
        if not os.path.exists(log_path):
            messagebox.showinfo("Log Not Found", f"Log file does not exist yet:\n{log_path}")
            return
        try:
            if sys.platform.startswith("win"):
                os.startfile(log_path)
            elif sys.platform == "darwin":
                subprocess.Popen(["open", log_path])
            else:
                subprocess.Popen(["xdg-open", log_path])
        except Exception as e:
            messagebox.showerror("Error", f"Could not open log file:\n{e}")

    def _show_log_context_menu(self, event):
        self.log_menu.tk_popup(event.x_root, event.y_root)

    def _copy_selected_log(self):
        try:
            selected = self.log_text.get(tk.SEL_FIRST, tk.SEL_LAST)
            self.clipboard_clear()
            self.clipboard_append(selected)
        except tk.TclError:
            pass

    def _select_all_log(self):
        self.log_text.configure(state=tk.NORMAL)
        self.log_text.tag_add(tk.SEL, "1.0", tk.END)
        self.log_text.configure(state=tk.DISABLED)

    # ==================== CONFIG LOAD / SAVE / TEST ====================

    def _load_existing_config(self):
        if not os.path.exists(CONFIG_FILE):
            return
        cfg = configparser.ConfigParser()
        cfg.read(CONFIG_FILE, encoding="utf-8")
        self.vars["callsign"].set(cfg.get("STATION", "callsign", fallback="N0CALL"))
        self.vars["sync_interval"].set(cfg.get("GATEWAY", "sync_interval_seconds", fallback="300"))
        self.vars["max_bytes"].set(cfg.get("GATEWAY", "max_message_bytes", fallback="5000"))
        self.vars["log_file"].set(cfg.get("GATEWAY", "log_file_path", fallback="gateway.log"))
        self.vars["db_paths"].set(cfg.get("VARAC", "db_paths", fallback=r"C:\VarAC\VarAC.db"))
        self.vars["telnet_host"].set(cfg.get("TELNET_NODE", "host", fallback="127.0.0.1"))
        self.vars["telnet_port"].set(cfg.get("TELNET_NODE", "port", fallback="8015"))
        self.vars["telnet_pass"].set(cfg.get("TELNET_NODE", "password", fallback=""))
        self.vars["connect_cmd"].set(cfg.get("TELNET_NODE", "connect_bbs_cmd", fallback="C 2 MYBBS"))
        self.vars["pop3_host"].set(cfg.get("POP3_SERVER", "host", fallback="127.0.0.1"))
        self.vars["pop3_port"].set(cfg.get("POP3_SERVER", "port", fallback="110"))
        self.vars["pop3_user"].set(cfg.get("POP3_SERVER", "user", fallback="N0CALL"))
        self.vars["pop3_pass"].set(cfg.get("POP3_SERVER", "pass", fallback=""))
        self.vars["pop3_timeout"].set(cfg.get("POP3_SERVER", "timeout", fallback="10"))
        self.vars["enable_bcast"].set(cfg.getboolean("TPRFN_NETWORK", "enable_network_broadcast", fallback=False))
        self.vars["bcast_cmd"].set(cfg.get("TPRFN_NETWORK", "outbound_bulletin_cmd", fallback="SB VARNET@TPRFN"))

    def _existing(self, section, key, default):
        """1.0.4: a value from the current gwconfig.ini that the window has no field for."""
        old = configparser.ConfigParser()
        try:
            old.read(CONFIG_FILE, encoding="utf-8")
            return old.get(section, key, fallback=default)
        except Exception:
            return default

    def _save_config(self):
        call = self.vars["callsign"].get().strip().upper()
        if not call or call == "N0CALL":
            messagebox.showwarning("Invalid Callsign", "Please enter your actual amateur radio callsign (not N0CALL).")
            return

        try:
            int(self.vars["sync_interval"].get().strip())
            int(self.vars["max_bytes"].get().strip())
            int(self.vars["telnet_port"].get().strip())
            int(self.vars["pop3_port"].get().strip())
        except ValueError:
            messagebox.showerror("Invalid Number", "Sync Interval, Max Bytes, Telnet Port, and POP3 Port must be whole numbers.")
            return

        cfg = configparser.ConfigParser()
        cfg["STATION"] = {"callsign": call}
        cfg["GATEWAY"] = {
            "sync_interval_seconds": self.vars["sync_interval"].get().strip(),
            "log_file_path": self.vars["log_file"].get().strip(),
            "max_message_bytes": self.vars["max_bytes"].get().strip(),
        }
        cfg["VARAC"] = {"db_paths": self.vars["db_paths"].get().strip()}
        cfg["TELNET_NODE"] = {
            "host": self.vars["telnet_host"].get().strip(),
            "port": self.vars["telnet_port"].get().strip(),
            "password": self.vars["telnet_pass"].get().strip(),
            "connect_bbs_cmd": self.vars["connect_cmd"].get().strip(),
        }
        cfg["POP3_SERVER"] = {
            "host": self.vars["pop3_host"].get().strip(),
            "port": self.vars["pop3_port"].get().strip(),
            "user": self.vars["pop3_user"].get().strip().upper(),
            "pass": self.vars["pop3_pass"].get().strip(),
            "timeout": self.vars["pop3_timeout"].get().strip(),
        }
        cfg["TPRFN_NETWORK"] = {
            "enable_network_broadcast": "true" if self.vars["enable_bcast"].get() else "false",
            "outbound_bulletin_cmd": self.vars["bcast_cmd"].get().strip(),
            # 1.0.4: keep the daily limit, which has no field here
            "daily_limit_per_sender": self._existing("TPRFN_NETWORK", "daily_limit_per_sender", "5"),
        }

        with open(CONFIG_FILE, "w", encoding="utf-8") as f:
            cfg.write(f)

        if os.name != "nt":
            try:
                os.chmod(CONFIG_FILE, 0o600)
            except Exception:
                pass

        messagebox.showinfo("Saved", f"Configuration saved to:\n{CONFIG_FILE}\n\nYou can now run bpqvmail.py.")

    def _test_connections(self):
        results = []

        # 1. Check VarAC SQLite DB(s)
        paths = [p.strip() for p in self.vars["db_paths"].get().split(",") if p.strip()]
        if not paths:
            results.append("[FAIL] VarAC DB: No database path entered.")
        for p in paths:
            if not os.path.exists(p):
                results.append(f"[FAIL] VarAC DB not found: {p}")
            else:
                try:
                    conn = sqlite3.connect(p)
                    cur = conn.cursor()
                    cur.execute("SELECT COUNT(*) FROM vmail;")
                    count = cur.fetchone()[0]
                    conn.close()
                    results.append(f"[OK] VarAC DB verified ({count} total vmails): {p}")
                except Exception as e:
                    results.append(f"[FAIL] VarAC DB schema error ({p}): {e}")

        # 2. Check BPQ Telnet Socket
        t_host = self.vars["telnet_host"].get().strip()
        try:
            t_port = int(self.vars["telnet_port"].get().strip())
            s = socket.create_connection((t_host, t_port), timeout=5)
            banner = s.recv(1024).decode("utf-8", errors="ignore").strip().splitlines()
            s.close()
            first_line = banner[0] if banner else "Connected"
            results.append(f"[OK] BPQ Telnet ({t_host}:{t_port}): {first_line}")
        except Exception as e:
            results.append(f"[FAIL] BPQ Telnet ({t_host}:{self.vars['telnet_port'].get()}): {e}")

        # 3. Check BPQ POP3 Authentication
        p_host = self.vars["pop3_host"].get().strip()
        try:
            p_port = int(self.vars["pop3_port"].get().strip())
            pop = poplib.POP3(p_host, p_port, timeout=5)
            pop.user(self.vars["pop3_user"].get().strip())
            pop.pass_(self.vars["pop3_pass"].get().strip())
            msg_count, _ = pop.stat()
            pop.quit()
            results.append(f"[OK] BPQ POP3 authenticated ({msg_count} message(s) in inbox)")
        except Exception as e:
            results.append(f"[FAIL] BPQ POP3 ({p_host}:{self.vars['pop3_port'].get()}): {e}")

        messagebox.showinfo("Gateway Diagnostic Results", "\n\n".join(results))


if __name__ == "__main__":
    app = GatewaySetupGUI()
    app.mainloop()
