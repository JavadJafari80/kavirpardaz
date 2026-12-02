from pathlib import Path

from PIL import Image

src = Path(r"C:\Users\JAVAD\.cursor\projects\d-Laravel-KavirPardaz-arg\assets\ui__________-519832e3-fae2-4feb-a8c1-b4bde585a3e3.jpg")
out = Path(r"d:\Laravel\KavirPardaz_arg\public\img\home")
im = Image.open(src).convert("RGB")
W, H = im.size

crops = {
    "hero-visual.jpg": (0, 72, 350, 248),
    # photo-only (exclude white caption area of cards)
    "card-hardware.jpg": (30, 393, 184, 452),
    "card-consulting.jpg": (194, 393, 346, 452),
    "card-software.jpg": (354, 393, 506, 452),
    "card-network.jpg": (514, 393, 658, 452),
    # office photo only
    "about-office.jpg": (10, 548, 310, 652),
    # headset side of CTA
    "cta-consult.jpg": (520, 712, 662, 792),
    "review-avatar.jpg": (52, 852, 102, 902),
    "article-1.jpg": (358, 850, 442, 905),
    "article-2.jpg": (458, 850, 542, 905),
    "article-3.jpg": (558, 850, 648, 905),
}


def save_up(name, box, min_w=1000):
    x1, y1, x2, y2 = box
    crop = im.crop((max(0, x1), max(0, y1), min(W, x2), min(H, y2)))
    scale = max(2, round(min_w / max(crop.width, 1)))
    crop = crop.resize((crop.width * scale, crop.height * scale), Image.Resampling.LANCZOS)
    path = out / name
    crop.save(path, quality=94)
    print(name, crop.size, path.stat().st_size)


for n, b in crops.items():
    save_up(n, b)

print("ok")
