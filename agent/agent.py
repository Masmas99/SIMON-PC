
"""
EDMMS Endpoint Agent v1.1

Feature:
- Auto Register
- Heartbeat
- CPU RAM Disk Monitoring
- Network Monitoring
- Hardware Inventory
- Process Monitoring
- Screenshot
- Remote Command
- Auto Reconnect
"""


import os
import sys
import json
import time
import uuid
import base64
import socket
import platform
import subprocess
import urllib.request
import urllib.parse
import urllib.error
import logging
import threading
import py_compile
import hashlib


from dataclasses import dataclass


try:
    import psutil

except ImportError:

    print(
        "Install dependency:"
    )

    print(
        "pip install psutil pillow pyautogui"
    )

    sys.exit(1)




# ==========================================
# LOGGING
# ==========================================


BASE_DIR = os.path.dirname(os.path.abspath(__file__))
AGENT_VERSION = "1.4.9"
NO_WINDOW = getattr(subprocess, "CREATE_NO_WINDOW", 0) if platform.system() == "Windows" else 0

logging.basicConfig(

    filename=os.path.join(BASE_DIR, "agent.log"),

    level=logging.INFO,

    format=
    "%(asctime)s | %(levelname)s | %(message)s"

)



# ==========================================
# CONFIG
# ==========================================


@dataclass
class AgentConfig:


    server_url:str

    master_key:str

    agent_uuid:str

    api_token:str


    interval:int=5

    screenshot_interval:int=5




# ==========================================
# EDMMS AGENT
# ==========================================


class EDMMSAgent:



    def __init__(self,config):


        self.config=config


        self.endpoint = (
            config.server_url.rstrip("/")
            + "/api/agent"
        )

        self.action_routes = {
            "register": "/register",
            "heartbeat": "/heartbeat",
            "send_status": "/status",
            "upload_hardware": "/hardware",
            "upload_software": "/software",
            "upload_process": "/processes",
            "upload_screenshot": "/screenshot",
            "get_command": "/commands/pending",
            "send_result": "/commands/result",
        }



        self.last_net = (
            psutil.net_io_counters()
        )


        self.last_time=time.time()
        self._cached_public_ip = None
        self._last_public_ip_check = 0
        self._public_ip_thread_running = False
        self._last_local_ip = None
        self._cached_location = None
        self._last_location_check = 0
        self._location_lock = threading.Lock()
        self._location_thread_running = False
        self._last_update_attempt = 0





    # ======================================
    # HTTP REQUEST
    # ======================================


    def request(
        self,
        action,
        data
    ):


        route = self.action_routes.get(action, "/" + urllib.parse.quote(action))
        url = self.endpoint + route



        body=json.dumps(
            data
        ).encode()



        headers={


            "Content-Type":
            "application/json",


            "X-API-KEY":
            self.config.master_key


        }




        req=urllib.request.Request(

            url,

            data=body,

            headers=headers,

            method="POST"

        )



        try:


            with urllib.request.urlopen(

                req,

                timeout=10

            ) as response:


                result=json.loads(

                    response.read()
                    .decode()

                )



                if not result.get(
                    "success",
                    False
                ):

                    raise Exception(

                        result.get(
                            "message",
                            "API Error"
                        )

                    )



                return result



        except urllib.error.HTTPError as e:
            if e.code == 410:
                try:
                    err_body = json.loads(e.read().decode())
                    if (err_body.get("data") or {}).get("action") == "self_uninstall":
                        self.self_uninstall()
                except SystemExit:
                    raise
                except Exception:
                    pass
            raise Exception(f"Server tidak tersedia : {e}")

        except urllib.error.URLError as e:


            raise Exception(

                f"Server tidak tersedia : {e}"

            )






    # ======================================
    # IDENTITY
    # ======================================


    def identity(self):
        payload = {
            "agent_uuid": self.config.agent_uuid,
            "api_token": self.config.api_token,
            "hostname": socket.gethostname(),
            "computer_name": socket.gethostname(),
            "ip_address": self.get_ip(),
            "public_ip": self.get_public_ip(),
            "mac_address": self.get_mac(),
            "os_name": platform.system(),
            "os_version": platform.version(),
            "agent_version": AGENT_VERSION,
        }
        loc = self.get_device_location()
        if loc:
            payload["latitude"] = loc[0]
            payload["longitude"] = loc[1]
            payload["location_source"] = "gps"
        return payload





    # ======================================
    # REGISTER
    # ======================================


    def register(self):


        result=self.request(

            "register",

            self.identity()

        )


        logging.info(
            "REGISTER OK (device_id=%s)",
            (result.get("data") or {}).get("device_id"),
        )


        return result





    # ======================================
    # HEARTBEAT
    # ======================================


    def heartbeat(self):


        result=self.request(

            "heartbeat",

            self.identity()

        )


        logging.info(

            "Heartbeat OK"

        )

        latest = (result.get("data") or {}).get("latest_agent_version")
        if latest and self._is_newer_version(latest):
            now = time.time()
            if now - self._last_update_attempt >= 60:
                self._last_update_attempt = now
                try:
                    self.self_update(reason=f"Auto-update v{AGENT_VERSION} -> v{latest}")
                except SystemExit:
                    raise
                except Exception as exc:
                    logging.warning("Auto-update gagal: %s", exc)


        return result





    # ======================================
    # STATUS
    # ======================================


    def send_status(self):


        data=self.identity()


        data.update(

            self.metrics()

        )


        result=self.request(

            "send_status",

            data

        )


        logging.info(

            "Status sent"

        )


        return result





    # ======================================
    # METRICS
    # ======================================


    def metrics(self):


        cpu=psutil.cpu_percent(
            interval=1
        )


        ram=psutil.virtual_memory()


        disk=psutil.disk_usage("/")


        battery=(
            psutil.sensors_battery()
        )


        upload,download=(

            self.network_speed()

        )



        return {


            "cpu_usage":
            round(cpu,2),



            "ram_usage":
            round(ram.percent,2),



            "disk_usage":
            round(disk.percent,2),



            "network_upload_kbps":
            upload,



            "network_download_kbps":
            download,



            "battery_percent":

            battery.percent
            if battery
            else None,



            "uptime_seconds":

            int(
                time.time()
                -
                psutil.boot_time()
            )

        }






    # ======================================
    # NETWORK SPEED FIX
    # ======================================


    def network_speed(self):


        now=time.time()


        current=psutil.net_io_counters()



        elapsed=max(

            now-self.last_time,

            1

        )



        upload=(

            current.bytes_sent

            -
            self.last_net.bytes_sent

        )



        download=(

            current.bytes_recv

            -
            self.last_net.bytes_recv

        )



        self.last_net=current

        self.last_time=now




        return (

            round(
                upload/1024/elapsed,
                2
            ),


            round(
                download/1024/elapsed,
                2
            )

        )





    # ======================================
    # IP ADDRESS
    # ======================================


    def get_ip(self):


        try:


            s=socket.socket(

                socket.AF_INET,

                socket.SOCK_DGRAM

            )


            s.connect(

                (
                    "8.8.8.8",
                    80
                )

            )


            ip=s.getsockname()[0]


            s.close()


            return ip



        except:


            return "127.0.0.1"

    def get_mac(self):
        try:
            active_ip = self.get_ip()
            if_addrs = psutil.net_if_addrs()
            if_stats = psutil.net_if_stats()
            af_link = getattr(psutil, "AF_LINK", None)
            if af_link is not None:
                virtual_keywords = (
                    "virtualbox", "vmware", "vethernet", "hyper-v", "tailscale",
                    "tap-", "tun", "openvpn", "loopback", "bluetooth", "wsl", "zerotier",
                )
                # Known virtual adapter MAC OUI prefixes (e.g. VirtualBox Host-Only uses 0A:00:27
                # even when Windows names the interface "Ethernet 4"!)
                virtual_mac_prefixes = (
                    "0A:00:27", "08:00:27",
                    "00:50:56", "00:0C:29", "00:05:69",
                    "00:15:5D", "00:FF:",
                )

                def _is_wifi(name):
                    lname = name.lower()
                    return any(k in lname for k in ("wi-fi", "wifi", "wireless", "wlan"))

                def _is_virtual_iface(name, mac):
                    lname = name.lower()
                    if any(k in lname for k in virtual_keywords):
                        return True
                    if any(mac.startswith(p) for p in virtual_mac_prefixes):
                        return True
                    return False

                def _extract_mac(addrs):
                    for a in addrs:
                        if a.family == af_link and a.address:
                            mac = a.address.replace("-", ":").upper()
                            if len(mac.replace(":", "")) == 12 and mac != "00:00:00:00:00:00":
                                return mac
                    return None

                # 1. Best match: the interface owning active_ip (real internet/LAN gateway route)
                #    if it is a physical Ethernet adapter (not Wi-Fi, not VirtualBox/VMware/VPN)
                for iface, addrs in if_addrs.items():
                    has_active_ip = any(
                        a.family == socket.AF_INET and a.address == active_ip
                        for a in addrs
                    )
                    if has_active_ip and not _is_wifi(iface):
                        mac = _extract_mac(addrs)
                        if mac and not _is_virtual_iface(iface, mac):
                            return mac

                # 2. Any other UP physical Ethernet adapter with a real IPv4 address
                for iface, addrs in if_addrs.items():
                    if _is_wifi(iface):
                        continue
                    stat = if_stats.get(iface)
                    if stat and not stat.isup:
                        continue
                    has_ipv4 = any(
                        a.family == socket.AF_INET and a.address
                        and not a.address.startswith("127.")
                        and not a.address.startswith("169.254.")
                        for a in addrs
                    )
                    if has_ipv4:
                        mac = _extract_mac(addrs)
                        if mac and not _is_virtual_iface(iface, mac):
                            return mac

                # 3. Fallback: interface owning active_ip (e.g., Wi-Fi)
                for iface, addrs in if_addrs.items():
                    has_active_ip = any(
                        a.family == socket.AF_INET and a.address == active_ip
                        for a in addrs
                    )
                    if has_active_ip:
                        mac = _extract_mac(addrs)
                        if mac and not _is_virtual_iface(iface, mac):
                            return mac
        except Exception:
            pass
        try:
            node = uuid.getnode()
            return ":".join(f"{(node >> shift) & 0xFF:02X}" for shift in range(40, -1, -8))
        except Exception:
            return None

    def _refresh_public_ip_bg(self):
        try:
            with urllib.request.urlopen("https://api.ipify.org", timeout=3) as resp:
                ip = resp.read().decode().strip()
                if ip:
                    self._cached_public_ip = ip
        except Exception:
            pass
        finally:
            self._public_ip_thread_running = False

    def get_public_ip(self):
        now = time.time()
        local_ip = self.get_ip()
        local_changed = (self._last_local_ip is not None and local_ip != self._last_local_ip)
        self._last_local_ip = local_ip

        should_refresh = (
            local_changed
            or (self._cached_public_ip is None and (now - self._last_public_ip_check >= 15))
            or (now - self._last_public_ip_check >= 120)
        )
        if should_refresh and not self._public_ip_thread_running:
            self._last_public_ip_check = now
            self._public_ip_thread_running = True
            threading.Thread(target=self._refresh_public_ip_bg, daemon=True).start()

        return self._cached_public_ip

    def _fetch_windows_location(self):
        if platform.system() != "Windows":
            return None

        ps_script = (
            "Add-Type -AssemblyName System.Device; "
            "$w = New-Object System.Device.Location.GeoCoordinateWatcher([System.Device.Location.GeoPositionAccuracy]::High); "
            "$w.Start(); "
            "$limit = (Get-Date).AddSeconds(10); "
            "while (($w.Status -ne 'Ready') -and ($w.Permission -ne 'Denied') -and ((Get-Date) -lt $limit)) { Start-Sleep -Milliseconds 200 }; "
            "$c = $w.Position.Location; "
            "$w.Stop(); "
            "if ($c -and -not $c.IsUnknown -and $c.HorizontalAccuracy -gt 0 -and $c.HorizontalAccuracy -le 500) { "
            "$ci = [System.Globalization.CultureInfo]::InvariantCulture; "
            "Write-Output ($c.Latitude.ToString($ci) + ',' + $c.Longitude.ToString($ci)) "
            "}"
        )

        try:
            res = subprocess.run(
                ["powershell", "-NoProfile", "-ExecutionPolicy", "Bypass", "-Command", ps_script],
                capture_output=True,
                text=True,
                timeout=14,
                creationflags=NO_WINDOW,
            )
            out = (res.stdout or "").strip()
            if "," in out:
                lat_str, lng_str = out.split(",", 1)
                lat = float(lat_str.strip())
                lng = float(lng_str.strip())
                if -90.0 <= lat <= 90.0 and -180.0 <= lng <= 180.0:
                    return (round(lat, 7), round(lng, 7))
        except Exception as exc:
            logging.debug("Windows Location tidak tersedia: %s", exc)

        return None

    def _refresh_location_bg(self):
        try:
            loc = self._fetch_windows_location()
            if loc:
                with self._location_lock:
                    self._cached_location = loc
        finally:
            with self._location_lock:
                self._location_thread_running = False

    def get_device_location(self):
        now = time.time()
        with self._location_lock:
            cached = self._cached_location
            is_first = (self._last_location_check == 0)
            elapsed = now - self._last_location_check
            running = self._location_thread_running

        # Always fetch in background so register/heartbeat is instant right after Windows boot
        if (is_first or elapsed >= 60) and not running:
            with self._location_lock:
                self._last_location_check = now
                self._location_thread_running = True
            threading.Thread(target=self._refresh_location_bg, daemon=True).start()

        return cached

    def send_wol_magic_packet(self, mac_address):
        import ipaddress

        cleaned = str(mac_address or "").replace(":", "").replace("-", "").replace(".", "").strip()
        if len(cleaned) != 12:
            raise Exception("Format MAC Address tidak valid (contoh: AA:BB:CC:DD:EE:FF)")
        mac_bytes = bytes.fromhex(cleaned)
        packet = b"\xff" * 6 + mac_bytes * 16

        # Collect active local IPv4 interfaces + their exact subnet broadcasts
        iface_targets = []
        all_broadcasts = {"255.255.255.255"}
        try:
            for addrs in psutil.net_if_addrs().values():
                for a in addrs:
                    if a.family == socket.AF_INET and a.address and not a.address.startswith("127."):
                        bcast = getattr(a, "broadcast", None)
                        if not bcast and getattr(a, "netmask", None):
                            try:
                                net = ipaddress.IPv4Network(f"{a.address}/{a.netmask}", strict=False)
                                bcast = str(net.broadcast_address)
                            except Exception:
                                bcast = None
                        if not bcast:
                            parts = a.address.split(".")
                            if len(parts) == 4:
                                bcast = f"{parts[0]}.{parts[1]}.{parts[2]}.255"
                        if bcast:
                            all_broadcasts.add(bcast)
                        iface_targets.append((a.address, bcast))
        except Exception:
            pass

        # 1. Bind per-interface so multi-NIC Windows hosts (LAN + Wi-Fi + Tailscale/VirtualBox)
        #    send the Magic Packet out of EVERY physical LAN adapter.
        sent_count = 0
        for local_ip, bcast in iface_targets:
            targets_for_iface = ["255.255.255.255"]
            if bcast and bcast != "255.255.255.255":
                targets_for_iface.append(bcast)
            try:
                with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as sock:
                    sock.setsockopt(socket.SOL_SOCKET, socket.SO_BROADCAST, 1)
                    sock.bind((local_ip, 0))
                    for target in targets_for_iface:
                        for port in (9, 7):
                            try:
                                sock.sendto(packet, (target, port))
                                sent_count += 1
                            except Exception:
                                pass
            except Exception:
                pass

        # 2. Fallback unbound broadcast socket
        with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as sock:
            sock.setsockopt(socket.SOL_SOCKET, socket.SO_BROADCAST, 1)
            for target in all_broadcasts:
                for port in (9, 7):
                    try:
                        sock.sendto(packet, (target, port))
                        sent_count += 1
                    except Exception:
                        pass

        if sent_count == 0:
            raise Exception("Gagal mengirim paket Wake-on-LAN ke jaringan lokal.")

    def self_uninstall(self):
        logging.info("Device dihapus dari server. Memulai auto-uninstall dari Windows Startup...")
        if platform.system() == "Windows":
            try:
                import winreg
                with winreg.OpenKey(
                    winreg.HKEY_CURRENT_USER,
                    r"Software\Microsoft\Windows\CurrentVersion\Run",
                    0,
                    winreg.KEY_SET_VALUE,
                ) as key:
                    try:
                        winreg.DeleteValue(key, "SIMON-PC-Agent")
                    except FileNotFoundError:
                        pass
            except Exception as exc:
                logging.warning("Gagal menghapus startup registry: %s", exc)
            try:
                subprocess.run(
                    ["schtasks", "/Delete", "/F", "/TN", "SIMON-PC-Agent"],
                    capture_output=True,
                    creationflags=NO_WINDOW,
                )
            except Exception:
                pass
        sys.exit(0)

    def _parse_version(self, version_str):
        try:
            return tuple(int(p) for p in str(version_str or "0").strip().split("."))
        except Exception:
            return (0,)

    def _is_newer_version(self, remote_version):
        return self._parse_version(remote_version) > self._parse_version(AGENT_VERSION)

    def _download_and_apply_update(self):
        base_server = self.config.server_url.rstrip("/")
        parsed = urllib.parse.urlparse(base_server)
        is_local = (parsed.hostname or "").lower() in ("localhost", "127.0.0.1")
        if parsed.scheme != "https" and not is_local:
            raise Exception("Auto-update hanya diizinkan melalui HTTPS.")

        manifest_url = f"{base_server}/agent/manifest"
        with urllib.request.urlopen(manifest_url, timeout=15) as mresp:
            manifest = json.loads(mresp.read().decode("utf-8"))

        expected_hashes = (manifest.get("files") or {}) if isinstance(manifest, dict) else {}
        files = ["agent.py", "popup_message.py", "requirements.txt"]
        staged = []

        for filename in files:
            expected_sha = str(expected_hashes.get(filename) or "").strip().lower()
            if len(expected_sha) != 64:
                raise Exception(f"Checksum SHA-256 untuk {filename} tidak tersedia di manifest.")

            url = f"{base_server}/agent/download/{filename}"
            tmp_path = os.path.join(BASE_DIR, f"{filename}.tmp")
            with urllib.request.urlopen(url, timeout=20) as resp:
                content = resp.read()
            if not content:
                raise Exception(f"File {filename} kosong dari server.")

            actual_sha = hashlib.sha256(content).hexdigest().lower()
            if actual_sha != expected_sha:
                raise Exception(f"Verifikasi SHA-256 gagal untuk {filename}.")

            with open(tmp_path, "wb") as fh:
                fh.write(content)
            if filename.endswith(".py"):
                py_compile.compile(tmp_path, doraise=True)
            staged.append((tmp_path, os.path.join(BASE_DIR, filename)))

        for tmp_path, dest_path in staged:
            os.replace(tmp_path, dest_path)

    def _restart_agent_process(self):
        vbs_path = os.path.join(BASE_DIR, "launch_silent.vbs")
        if platform.system() == "Windows" and os.path.isfile(vbs_path):
            subprocess.Popen(
                ["wscript.exe", vbs_path],
                cwd=BASE_DIR,
                creationflags=NO_WINDOW,
            )
        else:
            subprocess.Popen(
                [sys.executable, os.path.abspath(__file__)] + sys.argv[1:],
                cwd=BASE_DIR,
                creationflags=NO_WINDOW,
            )

    def self_update(self, reason="Remote update"):
        logging.info("Memulai update agent: %s", reason)
        self._download_and_apply_update()
        logging.info("Update agent selesai, memulai ulang proses agent...")
        self._restart_agent_process()
        sys.exit(0)
            # ======================================
    # HARDWARE INFORMATION
    # ======================================


    def upload_hardware(self):


        hardware={


            "cpu_model":
            platform.processor(),



            "cpu_cores":
            psutil.cpu_count(
                logical=False
            ),



            "cpu_threads":
            psutil.cpu_count(
                logical=True
            ),



            "ram_total_mb":

            int(

                psutil.virtual_memory()
                .total

                /

                1024

                /

                1024

            ),



            "disk_total_gb":

            round(

                psutil.disk_usage("/")
                .total

                /

                1024

                /

                1024

                /

                1024,

                2

            ),



            "gpu_model":

            self.get_gpu(),



            "motherboard":

            self.get_motherboard(),



            "bios_version":

            self.get_bios(),

            "monitor_info":

            self.get_monitor_info(),

            "printer_info":

            self.get_printer_info()

        }



        data=self.identity()


        data["hardware"]=hardware



        result=self.request(

            "upload_hardware",

            data

        )


        logging.info(

            "Hardware uploaded"

        )


        return result







    # ======================================
    # GPU DETECTION
    # ======================================


    def get_gpu(self):


        try:


            if platform.system()=="Windows":


                result=subprocess.check_output(

                    [

                        "powershell",

                        "-NoProfile",

                        "-Command",

                        "Get-CimInstance Win32_VideoController | Select -Expand Name"

                    ],

                    text=True,

                    creationflags=NO_WINDOW

                )


                return result.strip()



            else:


                result=subprocess.check_output(

                    [

                        "lspci"

                    ],

                    text=True

                )


                for line in result.splitlines():


                    if (
                        "VGA"
                        in line
                        or
                        "3D"
                        in line
                    ):

                        return line.strip()



        except Exception:


            return None







    # ======================================
    # MOTHERBOARD
    # ======================================


    def get_motherboard(self):


        try:


            if platform.system()=="Windows":


                result=subprocess.check_output(

                    [

                        "powershell",

                        "-NoProfile",

                        "-Command",

                        "Get-CimInstance Win32_BaseBoard | Select -Expand Product"

                    ],

                    text=True,

                    creationflags=NO_WINDOW

                )


                return result.strip()



        except:


            return None







    # ======================================
    # BIOS
    # ======================================


    def get_bios(self):


        try:


            if platform.system()=="Windows":


                result=subprocess.check_output(

                    [

                        "powershell",

                        "-NoProfile",

                        "-Command",

                        "Get-CimInstance Win32_BIOS | Select -Expand SMBIOSBIOSVersion"

                    ],

                    text=True,

                    creationflags=NO_WINDOW

                )


                return result.strip()



        except:


            return None

    def get_monitor_info(self):
        try:
            if platform.system() == "Windows":
                ps = (
                    "$m = Get-CimInstance Win32_DesktopMonitor | Select-Object -ExpandProperty Name | Where-Object { $_ }; "
                    "$v = Get-CimInstance Win32_VideoController | Where-Object { $_.CurrentHorizontalResolution } | Select-Object -First 1; "
                    "$res = if ($v) { \"$($v.CurrentHorizontalResolution)x$($v.CurrentVerticalResolution)\" } else { '' }; "
                    "$names = ($m | Select-Object -Unique) -join ', '; "
                    "if ($names -and $res) { \"$names ($res)\" } elseif ($names) { $names } else { $res }"
                )
                result = subprocess.check_output(
                    ["powershell", "-NoProfile", "-Command", ps],
                    text=True,
                    creationflags=NO_WINDOW,
                )
                val = result.strip()
                return val[:255] if val else None
        except Exception:
            return None
        return None

    def get_printer_info(self):
        try:
            if platform.system() == "Windows":
                ps = "(Get-CimInstance Win32_Printer | Select-Object -ExpandProperty Name | Where-Object { $_ } | Select-Object -Unique) -join ', '"
                result = subprocess.check_output(
                    ["powershell", "-NoProfile", "-Command", ps],
                    text=True,
                    creationflags=NO_WINDOW,
                )
                val = result.strip()
                return val[:255] if val else None
        except Exception:
            return None
        return None

    def get_installed_software(self):
        software_list = []
        if platform.system() != "Windows":
            return software_list

        try:
            import winreg
        except ImportError:
            return software_list

        reg_paths = [
            (winreg.HKEY_LOCAL_MACHINE, r"SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall"),
            (winreg.HKEY_LOCAL_MACHINE, r"SOFTWARE\WOW6432Node\Microsoft\Windows\CurrentVersion\Uninstall"),
            (winreg.HKEY_CURRENT_USER, r"SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall"),
        ]

        seen = set()

        for hive, subkey_path in reg_paths:
            try:
                with winreg.OpenKey(hive, subkey_path) as key:
                    count = winreg.QueryInfoKey(key)[0]
                    for i in range(count):
                        try:
                            sub_name = winreg.EnumKey(key, i)
                            with winreg.OpenKey(key, sub_name) as subkey:
                                def read_val(val_name):
                                    try:
                                        v, _ = winreg.QueryValueEx(subkey, val_name)
                                        return str(v).strip() if v is not None else None
                                    except OSError:
                                        return None

                                name = read_val("DisplayName")
                                if not name:
                                    continue

                                version = read_val("DisplayVersion")
                                publisher = read_val("Publisher")
                                raw_date = read_val("InstallDate")
                                install_date = None
                                if raw_date and len(raw_date) == 8 and raw_date.isdigit():
                                    install_date = f"{raw_date[0:4]}-{raw_date[4:6]}-{raw_date[6:8]}"

                                dedup_key = (name.lower(), (version or "").lower())
                                if dedup_key in seen:
                                    continue
                                seen.add(dedup_key)

                                software_list.append({
                                    "name": name[:200],
                                    "version": version[:100] if version else None,
                                    "publisher": publisher[:150] if publisher else None,
                                    "install_date": install_date,
                                })
                        except OSError:
                            continue
            except OSError:
                continue

        software_list.sort(key=lambda item: item["name"].lower())
        return software_list

    def upload_software(self):
        software = self.get_installed_software()
        data = self.identity()
        data["software"] = software
        result = self.request("upload_software", data)
        logging.info("Software uploaded (%d items)", len(software))
        return result








    # ======================================
    # PROCESS MONITORING
    # ======================================


    def upload_process(self):


        processes=[]



        for p in psutil.process_iter(

            [

                "pid",

                "name",

                "cpu_percent",

                "memory_info"

            ]

        ):


            try:


                info=p.info



                processes.append({


                    "pid":

                    info["pid"],



                    "name":

                    info["name"],



                    "cpu_percent":

                    round(

                        info["cpu_percent"]
                        or 0,

                        2

                    ),



                    "ram_mb":

                    int(

                        info["memory_info"]
                        .rss

                        /

                        1024

                        /

                        1024

                    )

                })



            except (

                psutil.NoSuchProcess,

                psutil.AccessDenied

            ):


                continue





        processes=sorted(

            processes,

            key=lambda x:

            x["cpu_percent"],

            reverse=True

        )[:20]





        data=self.identity()


        data["processes"]=processes



        result=self.request(

            "upload_process",

            data

        )



        logging.info(

            "Process uploaded"

        )


        return result







    # ======================================
    # SCREENSHOT
    # ======================================


    def take_screenshot(self):

        if platform.system() == "Linux":
            if not os.environ.get("DISPLAY"):
                logging.warning("No display found")
                return None

        folder = os.path.join(BASE_DIR, "screenshots")
        os.makedirs(folder, exist_ok=True)

        filename = os.path.join(folder, "screen_" + str(int(time.time())) + ".jpg")

        # 1. Primary: Pillow ImageGrab (built into pillow, fast, no pyautogui bloat needed)
        try:
            from PIL import ImageGrab
            try:
                image = ImageGrab.grab(all_screens=True)
            except TypeError:
                image = ImageGrab.grab()
            image = image.resize((1600, 900))
            image.save(filename, "JPEG", quality=70, optimize=True)
            return filename
        except Exception as exc:
            logging.warning("PIL ImageGrab screenshot failed: %s", exc)

        # 2. Optional fallback: pyautogui if already installed (never pip-install at runtime)
        try:
            import pyautogui
            screenshot = pyautogui.screenshot()
            screenshot = screenshot.resize((1600, 900))
            screenshot.save(filename, "JPEG", quality=70, optimize=True)
            return filename
        except Exception as exc:
            logging.warning("pyautogui screenshot failed: %s", exc)

        return None
    # ======================================
    # ======================================
    # UPLOAD SCREENSHOT
    # ======================================

    def upload_screenshot(self):

        try:

            file = self.take_screenshot()

            if not file:

                logging.warning(

                    "Screenshot capture failed or unavailable; skipping screenshot upload."

                )

                return None


            with open(

                file,

                "rb"

            ) as f:

                encoded = base64.b64encode(

                    f.read()

                ).decode()


            data = self.identity()

            data["screenshot_base64"] = encoded


            result = self.request(

                "upload_screenshot",

                data

            )


            if result:

                logging.info(

                    "Screenshot uploaded"

                )

            else:

                logging.error(

                    "Screenshot upload failed"

                )


            try:

                os.remove(file)

            except Exception:

                pass


            return result


        except Exception:

            logging.exception(

                "UPLOAD SCREENSHOT ERROR"

            )

            return None


    # ======================================
    # REMOTE COMMAND
    # ======================================

    ALLOWED_COMMANDS = [

        "restart",

        "shutdown",

        "sleep",

        "lock",

        "logoff",

        "message",

        "wake",

        "update_agent"

    ]


    def get_command(self):

        data=self.identity()


        result=self.request(

            "get_command",

            data

        )


        payload = result.get(

            "data"

        )

        if payload is None:

            return


        if isinstance(payload, dict) and "command" in payload:

            command = payload["command"]

        else:

            command = payload


        if not isinstance(command, dict):

            return


        if command:

            logging.info(

                f"Command received {command}"

            )


            self.execute_command(

                command

            )



    def _sleep_windows(self):
        import ctypes
        from ctypes import wintypes

        kernel32 = ctypes.windll.kernel32
        advapi32 = ctypes.windll.advapi32
        powrprof = ctypes.windll.powrprof
        user32 = ctypes.windll.user32

        kernel32.GetCurrentProcess.restype = wintypes.HANDLE
        advapi32.OpenProcessToken.argtypes = [wintypes.HANDLE, wintypes.DWORD, ctypes.POINTER(wintypes.HANDLE)]
        advapi32.OpenProcessToken.restype = wintypes.BOOL

        class LUID(ctypes.Structure):
            _fields_ = [("LowPart", wintypes.DWORD), ("HighPart", wintypes.LONG)]

        class LUID_AND_ATTRIBUTES(ctypes.Structure):
            _fields_ = [("Luid", LUID), ("Attributes", wintypes.DWORD)]

        class TOKEN_PRIVILEGES(ctypes.Structure):
            _fields_ = [("PrivilegeCount", wintypes.DWORD), ("Privileges", LUID_AND_ATTRIBUTES * 1)]

        advapi32.LookupPrivilegeValueW.argtypes = [wintypes.LPCWSTR, wintypes.LPCWSTR, ctypes.POINTER(LUID)]
        advapi32.LookupPrivilegeValueW.restype = wintypes.BOOL
        advapi32.AdjustTokenPrivileges.argtypes = [
            wintypes.HANDLE,
            wintypes.BOOL,
            ctypes.POINTER(TOKEN_PRIVILEGES),
            wintypes.DWORD,
            ctypes.c_void_p,
            ctypes.c_void_p,
        ]
        advapi32.AdjustTokenPrivileges.restype = wintypes.BOOL
        kernel32.CloseHandle.argtypes = [wintypes.HANDLE]

        # 1. Enable SeShutdownPrivilege on current process token (required for SetSuspendState)
        h_token = wintypes.HANDLE()
        if advapi32.OpenProcessToken(kernel32.GetCurrentProcess(), 0x0028, ctypes.byref(h_token)):
            try:
                luid = LUID()
                if advapi32.LookupPrivilegeValueW(None, "SeShutdownPrivilege", ctypes.byref(luid)):
                    tp = TOKEN_PRIVILEGES(1, (LUID_AND_ATTRIBUTES(luid, 0x00000002),))
                    advapi32.AdjustTokenPrivileges(h_token, False, ctypes.byref(tp), 0, None, None)
            finally:
                kernel32.CloseHandle(h_token)

        # 2. Classic S3 systems: IsPwrSuspendAllowed() != 0 -> SetSuspendState puts PC to S3 sleep.
        #    Modern Standby (S0) laptops: IsPwrSuspendAllowed() == 0 -> SetSuspendState returns True
        #    as a silent no-op (Kernel-Power Event 187), so we must trigger Modern Standby directly.
        powrprof.IsPwrSuspendAllowed.restype = wintypes.BOOLEAN
        if powrprof.IsPwrSuspendAllowed():
            powrprof.SetSuspendState.argtypes = [wintypes.BOOL, wintypes.BOOL, wintypes.BOOL]
            powrprof.SetSuspendState.restype = wintypes.BOOL
            if powrprof.SetSuspendState(False, False, False):
                return True
            logging.warning("SetSuspendState returned False (err=%s), falling back to Modern Standby", kernel32.GetLastError())
        else:
            logging.info("Modern Standby (S0) terdeteksi (IsPwrSuspendAllowed=0); masuk sleep via ScreenOff/SC_MONITORPOWER.")

        # 3. Modern Standby (S0 Low Power Idle): CallNtPowerInformation(ScreenOff=73) + SC_MONITORPOWER=2
        s0_ok = False
        try:
            nt_status = powrprof.CallNtPowerInformation(73, None, 0, None, 0)
            if nt_status == 0:
                s0_ok = True
        except Exception as exc:
            logging.warning("CallNtPowerInformation(ScreenOff) failed: %s", exc)

        if not s0_ok:
            try:
                user32.SendMessageW.argtypes = [wintypes.HWND, wintypes.UINT, wintypes.WPARAM, wintypes.LPARAM]
                user32.SendMessageW(0xFFFF, 0x0112, 0xF170, 2)
                s0_ok = True
            except Exception as exc:
                logging.error("SendMessageW(SC_MONITORPOWER) failed: %s", exc)

        return s0_ok

    def execute_command(
            self,
            command
    ):


        command_type=command.get(
            "command_type"
        )


        payload=command.get(
            "payload",
            ""
        )


        result={}


        try:

            if command_type not in self.ALLOWED_COMMANDS:

                raise Exception(

                    "Command tidak diizinkan"

                )


            if command_type=="restart":

                if platform.system()=="Windows":

                    subprocess.run(

                        [

                            "shutdown",

                            "/r",

                            "/t",

                            "0"

                        ]

                    )

                else:

                    subprocess.run(

                        [

                            "systemctl",

                            "reboot"

                        ]

                    )


            elif command_type=="shutdown":

                if platform.system()=="Windows":

                    subprocess.run(

                        [

                            "shutdown",

                            "/s",

                            "/t",

                            "0"

                        ]

                    )

                else:

                    subprocess.run(

                        [

                            "systemctl",

                            "poweroff"

                        ]

                    )


            elif command_type=="sleep":

                self.send_result(
                    command.get("command_id"),
                    "executed",
                    "Perintah sleep dijalankan.",
                )

                if platform.system()=="Windows":
                    self._sleep_windows()
                else:
                    subprocess.run(
                        [
                            "systemctl",
                            "suspend"
                        ]
                    )
                return


            elif command_type=="lock":

                if platform.system()=="Windows":

                    subprocess.run(

                        [

                            "rundll32",

                            "user32.dll,LockWorkStation"

                        ]

                    )

                else:

                    subprocess.run(

                        [

                            "loginctl",

                            "lock-session"

                        ]

                    )


            elif command_type=="logoff":

                if platform.system()=="Windows":

                    subprocess.run(

                        [

                            "shutdown",

                            "/l"

                        ]

                    )

                else:

                    subprocess.run(

                        [

                            "gnome-session-quit",

                            "--logout",

                            "--no-prompt"

                        ]

                    )


            elif command_type == "message":
                popup_script = os.path.join(
                    os.path.dirname(os.path.abspath(__file__)),
                    "popup_message.py",
                )
                if os.path.isfile(popup_script):
                    creationflags = getattr(subprocess, "CREATE_NO_WINDOW", 0) if platform.system() == "Windows" else 0
                    subprocess.Popen(
                        [sys.executable, popup_script, str(payload or "")],
                        creationflags=creationflags,
                    )
                elif platform.system() == "Windows":
                    subprocess.run(["msg", "*", str(payload or "")])
                else:
                    subprocess.run(["notify-send", "SIMON-PC", str(payload or "")])

            elif command_type == "wake":
                self.send_wol_magic_packet(payload)

            elif command_type == "update_agent":
                self._download_and_apply_update()
                self.send_result(
                    command.get("command_id"),
                    "executed",
                    "Agent berhasil diperbarui ke versi terbaru dan restart otomatis.",
                )
                self._restart_agent_process()
                sys.exit(0)


            result={

                "status":

                "executed",


                "message":

                "Command berhasil"

            }


        except Exception as e:

            result={

                "status":

                "failed",


                "message":

                str(e)

            }


        self.send_result(

            command.get("command_id"),

            result["status"],

            result["message"]

        )


    # ======================================
    # SEND COMMAND RESULT
    # ======================================

    def send_result(

            self,

            command_id,

            status,

            message

    ):


        data=self.identity()


        data.update({

            "command_id":

            command_id,


            "status":

            status,


            "result_message":

            message

        })


        return self.request(

            "send_result",

            data

        )

# MAIN LOOP
# ==========================================


def _load_agent_config():
    if len(sys.argv) >= 5:
        return AgentConfig(
            server_url=sys.argv[1],
            master_key=sys.argv[2],
            agent_uuid=sys.argv[3],
            api_token=sys.argv[4],
        )

    cfg_path = os.path.join(BASE_DIR, "config.json")
    if os.path.isfile(cfg_path):
        with open(cfg_path, "r", encoding="utf-8-sig") as fh:
            raw = json.load(fh)
        if all(raw.get(k) for k in ("server_url", "master_key", "agent_uuid", "api_token")):
            return AgentConfig(
                server_url=str(raw["server_url"]),
                master_key=str(raw["master_key"]),
                agent_uuid=str(raw["agent_uuid"]),
                api_token=str(raw["api_token"]),
            )

    print("SIMON-PC Agent: config.json tidak ditemukan dan argumen CLI tidak lengkap.")
    sys.exit(1)


def _acquire_single_instance_lock():
    if platform.system() != "Windows":
        return None
    try:
        import ctypes
        kernel32 = ctypes.windll.kernel32
        for attempt in range(4):
            mutex = kernel32.CreateMutexW(None, False, "Local\\SIMON_PC_AGENT_SINGLE_INSTANCE")
            if kernel32.GetLastError() != 183:  # Not ERROR_ALREADY_EXISTS
                return mutex
            kernel32.CloseHandle(mutex)
            if attempt < 3:
                time.sleep(0.5)
        sys.exit(0)
    except Exception:
        return None


def main():
    _instance_mutex = _acquire_single_instance_lock()
    config = _load_agent_config()



    agent = EDMMSAgent(config)



    # Fast-connect startup: mark online immediately once network is ready (retry every 2s up to 30s)
    for _ in range(15):
        try:
            result = agent.register()
            if result.get("data"):
                agent.config.agent_uuid = result["data"]["agent_uuid"]
                agent.config.api_token = result["data"]["api_token"]
            print("[REGISTER] SUCCESS")
            break
        except Exception as e:
            print("[REGISTER ERROR]", e)
            time.sleep(2)

    last_hardware = 0
    last_process = 0
    last_screen = 0

    def _upload_inventory_bg():
        try:
            agent.upload_hardware()
        except Exception as hw_err:
            logging.warning("Hardware upload failed: %s", hw_err)
        try:
            agent.upload_software()
        except Exception as sw_err:
            logging.warning("Software upload failed: %s", sw_err)

    while True:
        try:
            print("[HEARTBEAT]")
            agent.heartbeat()
            agent.send_status()
            agent.get_command()

            # hardware & software 1 jam (non-blocking background thread)
            if time.time() - last_hardware > 3600:
                last_hardware = time.time()
                threading.Thread(target=_upload_inventory_bg, daemon=True).start()

            # process 1 menit
            if time.time() - last_process > 60:
                agent.upload_process()
                last_process = time.time()

            # screenshot 60 detik (1 menit)
            if time.time() - last_screen > 60:
                agent.upload_screenshot()
                last_screen = time.time()

            time.sleep(config.interval)

        except Exception as e:
            print("[AGENT ERROR]", e)
            logging.error(str(e))
            time.sleep(2)
        
if __name__ == "__main__":

    print(
        "EDMMS AGENT START"
    )

    main()