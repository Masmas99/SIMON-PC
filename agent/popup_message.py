"""
SIMON-PC Claymorphism Desktop Popup Message
Tampilan notifikasi desktop bertema Claymorphism (Soft 3D Blue & White)
selaras dengan Dashboard SIMON-PC.
Usage: python popup_message.py "Isi pesan" [judul]
"""

import sys
import platform
from datetime import datetime
import tkinter as tk


def draw_rounded_rect(canvas: tk.Canvas, x1: int, y1: int, x2: int, y2: int, r: int, **kwargs) -> int:
    points = [
        x1 + r, y1,
        x2 - r, y1,
        x2, y1,
        x2, y1 + r,
        x2, y2 - r,
        x2, y2,
        x2 - r, y2,
        x1 + r, y2,
        x1, y2,
        x1, y2 - r,
        x1, y1 + r,
        x1, y1,
    ]
    return canvas.create_polygon(points, smooth=True, splinesteps=24, **kwargs)


def show_modern_popup(message: str, title: str = "Pesan dari Administrator") -> None:
    root = tk.Tk()
    root.title(f"SIMON-PC — {title}")
    root.overrideredirect(True)
    root.attributes("-topmost", True)

    # Claymorphism palette (matching dashboard.css)
    chroma_key = "#ff00fe"
    clay_bg = "#eef2f7"
    clay_white = "#ffffff"
    clay_shadow_1 = "#d7e0ec"
    clay_shadow_2 = "#c4d1e2"
    clay_border = "#e2e8f0"
    blue_main = "#2563eb"
    blue_light = "#3b82f6"
    blue_hover = "#1d4ed8"
    blue_shadow = "#93b4f5"
    text_main = "#2d3748"
    text_muted = "#718096"

    is_windows = platform.system() == "Windows"
    if is_windows:
        root.configure(bg=chroma_key)
        root.wm_attributes("-transparentcolor", chroma_key)
    else:
        root.configure(bg=clay_bg)

    # Measure message height dynamically
    clean_msg = (message or "").strip() or "(Tidak ada isi pesan)"
    tmp_lbl = tk.Label(
        root,
        text=clean_msg,
        font=("Segoe UI", 11),
        wraplength=396,
        justify="left",
    )
    root.update_idletasks()
    msg_h = max(48, tmp_lbl.winfo_reqheight() + 8)
    tmp_lbl.destroy()

    pad = 16
    card_w = 468
    card_h = 198 + msg_h
    win_w = card_w + pad * 2
    win_h = card_h + pad * 2

    canvas = tk.Canvas(
        root,
        width=win_w,
        height=win_h,
        bg=chroma_key if is_windows else clay_bg,
        highlightthickness=0,
        bd=0,
    )
    canvas.pack(fill="both", expand=True)

    x1, y1 = pad, pad
    x2, y2 = pad + card_w, pad + card_h

    # Soft outer clay shadows
    draw_rounded_rect(canvas, x1 + 6, y1 + 8, x2 + 6, y2 + 8, 26, fill=clay_shadow_2, outline="")
    draw_rounded_rect(canvas, x1 + 3, y1 + 4, x2 + 3, y2 + 4, 26, fill=clay_shadow_1, outline="")

    # Main clay card surface
    draw_rounded_rect(canvas, x1, y1, x2, y2, 24, fill=clay_bg, outline=clay_white, width=2)
    draw_rounded_rect(canvas, x1 + 2, y1 + 2, x2 - 2, y2 - 2, 22, fill=clay_white, outline="")

    # Header icon badge (3D blue clay pill)
    ix1, iy1, ix2, iy2 = x1 + 22, y1 + 20, x1 + 66, y1 + 64
    draw_rounded_rect(canvas, ix1 + 2, iy1 + 3, ix2 + 2, iy2 + 3, 14, fill=blue_shadow, outline="")
    draw_rounded_rect(canvas, ix1, iy1, ix2, iy2, 14, fill=blue_main, outline=blue_light, width=1)
    canvas.create_text(
        (ix1 + ix2) // 2,
        (iy1 + iy2) // 2,
        text="🔔",
        font=("Segoe UI Emoji", 16),
        fill="#ffffff",
    )

    # Brand & Title
    canvas.create_text(
        x1 + 80,
        y1 + 29,
        text="SIMON-PC  •  NOTIFIKASI",
        font=("Segoe UI", 8, "bold"),
        fill=blue_main,
        anchor="w",
    )
    canvas.create_text(
        x1 + 80,
        y1 + 50,
        text=title,
        font=("Segoe UI", 12, "bold"),
        fill=text_main,
        anchor="w",
    )

    # Soft circular clay Close button
    cx1, cy1, cx2, cy2 = x2 - 54, y1 + 22, x2 - 20, y1 + 56
    close_shadow = draw_rounded_rect(canvas, cx1 + 2, cy1 + 2, cx2 + 2, cy2 + 2, 12, fill=clay_shadow_1, outline="")
    close_bg = draw_rounded_rect(canvas, cx1, cy1, cx2, cy2, 12, fill=clay_bg, outline=clay_white, width=1)
    close_txt = canvas.create_text(
        (cx1 + cx2) // 2,
        (cy1 + cy2) // 2,
        text="✕",
        font=("Segoe UI", 10, "bold"),
        fill=text_muted,
    )

    # Subtle divider line
    canvas.create_line(x1 + 22, y1 + 78, x2 - 22, y1 + 78, fill=clay_bg, width=2)

    # Inset Claymorphism message box
    mx1, my1 = x1 + 22, y1 + 92
    mx2, my2 = x2 - 22, my1 + msg_h + 24
    draw_rounded_rect(canvas, mx1, my1, mx2, my2, 18, fill=clay_shadow_1, outline="")
    draw_rounded_rect(canvas, mx1 + 2, my1 + 2, mx2 - 1, my2 - 1, 16, fill=clay_bg, outline=clay_white, width=1)

    canvas.create_text(
        mx1 + 18,
        my1 + 16,
        text=clean_msg,
        font=("Segoe UI", 11),
        fill=text_main,
        anchor="nw",
        width=card_w - 80,
    )

    # Footer: Timestamp pill (left) + Clay 3D "Mengerti" button (right)
    fy = my2 + 20
    timestamp = datetime.now().strftime("%d %b %Y, %H:%M")

    # Timestamp clay pill
    tx1, ty1, tx2, ty2 = x1 + 22, fy + 4, x1 + 215, fy + 36
    draw_rounded_rect(canvas, tx1, ty1, tx2, ty2, 16, fill=clay_bg, outline=clay_border, width=1)
    canvas.create_text(
        (tx1 + tx2) // 2,
        (ty1 + ty2) // 2,
        text=f"🕒  {timestamp}",
        font=("Segoe UI", 9, "bold"),
        fill=text_muted,
    )

    # Clay 3D primary button ("Mengerti")
    bx1, by1, bx2, by2 = x2 - 146, fy, x2 - 22, fy + 40
    btn_shadow = draw_rounded_rect(canvas, bx1 + 3, by1 + 4, bx2 + 3, by2 + 4, 16, fill=blue_shadow, outline="")
    btn_bg = draw_rounded_rect(canvas, bx1, by1, bx2, by2, 16, fill=blue_main, outline=blue_light, width=1)
    btn_txt = canvas.create_text(
        (bx1 + bx2) // 2,
        (by1 + by2) // 2,
        text="Mengerti",
        font=("Segoe UI", 10, "bold"),
        fill="#ffffff",
    )

    # Button interactions
    def close_app(_event=None):
        root.destroy()

    for tag in (btn_bg, btn_txt):
        canvas.tag_bind(tag, "<Button-1>", close_app)
        canvas.tag_bind(tag, "<Enter>", lambda _e: (canvas.itemconfig(btn_bg, fill=blue_hover), canvas.configure(cursor="hand2")))
        canvas.tag_bind(tag, "<Leave>", lambda _e: (canvas.itemconfig(btn_bg, fill=blue_main), canvas.configure(cursor="")))

    for tag in (close_bg, close_txt, close_shadow):
        canvas.tag_bind(tag, "<Button-1>", close_app)
        canvas.tag_bind(tag, "<Enter>", lambda _e: (canvas.itemconfig(close_bg, fill="#fee2e2"), canvas.itemconfig(close_txt, fill="#dc2626"), canvas.configure(cursor="hand2")))
        canvas.tag_bind(tag, "<Leave>", lambda _e: (canvas.itemconfig(close_bg, fill=clay_bg), canvas.itemconfig(close_txt, fill=text_muted), canvas.configure(cursor="")))

    # Drag window from anywhere except buttons
    drag_state = {"x": 0, "y": 0, "dragging": False}

    def on_press(event):
        if (bx1 <= event.x <= bx2 and by1 <= event.y <= by2) or (cx1 <= event.x <= cx2 and cy1 <= event.y <= cy2):
            drag_state["dragging"] = False
            return
        drag_state["x"] = event.x
        drag_state["y"] = event.y
        drag_state["dragging"] = True

    def on_motion(event):
        if not drag_state["dragging"]:
            return
        nx = root.winfo_x() + (event.x - drag_state["x"])
        ny = root.winfo_y() + (event.y - drag_state["y"])
        root.geometry(f"+{nx}+{ny}")

    canvas.bind("<Button-1>", on_press)
    canvas.bind("<B1-Motion>", on_motion)

    root.bind("<Return>", close_app)
    root.bind("<Escape>", close_app)

    # Center window on screen
    screen_w = root.winfo_screenwidth()
    screen_h = root.winfo_screenheight()
    pos_x = (screen_w - win_w) // 2
    pos_y = (screen_h - win_h) // 2
    root.geometry(f"{win_w}x{win_h}+{pos_x}+{pos_y}")

    # Notification sound on Windows
    try:
        import winsound

        winsound.MessageBeep(winsound.MB_ICONASTERISK)
    except Exception:
        pass

    root.focus_force()
    root.mainloop()


if __name__ == "__main__":
    msg_text = sys.argv[1] if len(sys.argv) > 1 else ""
    msg_title = sys.argv[2] if len(sys.argv) > 2 else "Pesan dari Administrator"
    show_modern_popup(msg_text, msg_title)
