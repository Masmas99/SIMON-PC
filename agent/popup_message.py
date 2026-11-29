"""
SIMON-PC Modern Desktop Popup Message
Menampilkan notifikasi pesan dari administrator dengan tampilan modern.
Usage: python popup_message.py "Isi pesan" [judul]
"""

import sys
from datetime import datetime
import tkinter as tk


def show_modern_popup(message: str, title: str = "Pesan dari Administrator") -> None:
    root = tk.Tk()
    root.title(f"SIMON-PC — {title}")
    root.overrideredirect(True)
    root.attributes("-topmost", True)

    bg_outer = "#cbd5e1"
    bg_card = "#ffffff"
    primary = "#2563eb"
    primary_hover = "#1d4ed8"
    text_dark = "#0f172a"
    text_muted = "#64748b"
    footer_bg = "#f8fafc"

    root.configure(bg=bg_outer)

    # Outer border frame
    border = tk.Frame(root, bg=bg_outer, padx=1, pady=1)
    border.pack(fill="both", expand=True)

    card = tk.Frame(border, bg=bg_card)
    card.pack(fill="both", expand=True)

    # Header bar (draggable)
    header = tk.Frame(card, bg=primary, padx=18, pady=14)
    header.pack(fill="x")

    drag_data = {"x": 0, "y": 0}

    def start_drag(event):
        drag_data["x"] = event.x
        drag_data["y"] = event.y

    def on_drag(event):
        x = root.winfo_x() + (event.x - drag_data["x"])
        y = root.winfo_y() + (event.y - drag_data["y"])
        root.geometry(f"+{x}+{y}")

    header.bind("<Button-1>", start_drag)
    header.bind("<B1-Motion>", on_drag)

    header_left = tk.Frame(header, bg=primary)
    header_left.pack(side="left", fill="x", expand=True)
    header_left.bind("<Button-1>", start_drag)
    header_left.bind("<B1-Motion>", on_drag)

    brand_lbl = tk.Label(
        header_left,
        text="SIMON-PC  •  NOTIFIKASI",
        font=("Segoe UI", 9, "bold"),
        fg="#bfdbfe",
        bg=primary,
        anchor="w",
    )
    brand_lbl.pack(fill="x")
    brand_lbl.bind("<Button-1>", start_drag)
    brand_lbl.bind("<B1-Motion>", on_drag)

    title_lbl = tk.Label(
        header_left,
        text=title,
        font=("Segoe UI", 12, "bold"),
        fg="#ffffff",
        bg=primary,
        anchor="w",
    )
    title_lbl.pack(fill="x", pady=(2, 0))
    title_lbl.bind("<Button-1>", start_drag)
    title_lbl.bind("<B1-Motion>", on_drag)

    close_btn = tk.Button(
        header,
        text="✕",
        font=("Segoe UI", 11, "bold"),
        fg="#ffffff",
        bg=primary,
        activeforeground="#ffffff",
        activebackground=primary_hover,
        bd=0,
        relief="flat",
        cursor="hand2",
        padx=6,
        pady=2,
        command=root.destroy,
    )
    close_btn.pack(side="right", anchor="n")

    # Body
    body = tk.Frame(card, bg=bg_card, padx=22, pady=20)
    body.pack(fill="both", expand=True)

    msg_lbl = tk.Label(
        body,
        text=message or "(Tidak ada isi pesan)",
        font=("Segoe UI", 11),
        fg=text_dark,
        bg=bg_card,
        justify="left",
        anchor="w",
        wraplength=390,
    )
    msg_lbl.pack(fill="both", expand=True)

    # Footer
    footer = tk.Frame(card, bg=footer_bg, padx=22, pady=12)
    footer.pack(fill="x")

    timestamp = datetime.now().strftime("%d %b %Y, %H:%M")
    time_lbl = tk.Label(
        footer,
        text=f"Diterima: {timestamp}",
        font=("Segoe UI", 9),
        fg=text_muted,
        bg=footer_bg,
    )
    time_lbl.pack(side="left")

    ok_btn = tk.Button(
        footer,
        text="Mengerti",
        font=("Segoe UI", 10, "bold"),
        fg="#ffffff",
        bg=primary,
        activeforeground="#ffffff",
        activebackground=primary_hover,
        bd=0,
        relief="flat",
        cursor="hand2",
        padx=18,
        pady=6,
        command=root.destroy,
    )
    ok_btn.pack(side="right")

    ok_btn.bind("<Enter>", lambda _e: ok_btn.configure(bg=primary_hover))
    ok_btn.bind("<Leave>", lambda _e: ok_btn.configure(bg=primary))

    # Keyboard shortcuts
    root.bind("<Return>", lambda _e: root.destroy())
    root.bind("<Escape>", lambda _e: root.destroy())

    # Center on screen
    root.update_idletasks()
    width = max(440, root.winfo_reqwidth())
    height = max(200, root.winfo_reqheight())
    screen_w = root.winfo_screenwidth()
    screen_h = root.winfo_screenheight()
    pos_x = (screen_w - width) // 2
    pos_y = (screen_h - height) // 2
    root.geometry(f"{width}x{height}+{pos_x}+{pos_y}")

    # Play subtle Windows notification sound
    try:
        import winsound

        winsound.MessageBeep(winsound.MB_ICONASTERISK)
    except Exception:
        pass

    root.focus_force()
    ok_btn.focus_set()
    root.mainloop()


if __name__ == "__main__":
    msg_text = sys.argv[1] if len(sys.argv) > 1 else ""
    msg_title = sys.argv[2] if len(sys.argv) > 2 else "Pesan dari Administrator"
    show_modern_popup(msg_text, msg_title)
