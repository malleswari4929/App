import cv2
import numpy as np
import sys
import os

# -----------------------------
# READ ARGUMENTS FROM PHP
# -----------------------------
room_image_path = sys.argv[1]   # full path of room image
paint_color     = sys.argv[2]   # color name (string)
output_path     = sys.argv[3]   # full output path

# -----------------------------
# BASIC VALIDATION
# -----------------------------
if not os.path.exists(room_image_path):
    print("ERROR: Room image not found")
    sys.exit(1)

# Normalize color name
paint_color = paint_color.strip().lower()

# -----------------------------
# COLOR MAP (EXTEND ANYTIME)
# -----------------------------
color_map = {
    "beige":  (210, 185, 165),
    "white":  (235, 235, 235),
    "grey":   (190, 190, 190),
    "gray":   (190, 190, 190),
    "blue":   (180, 200, 220),
    "green":  (185, 210, 190),
    "cream":  (220, 210, 190),
    "coral":  (240, 128, 128),
    "brown":  (180, 140, 110)
}

# Default color if not found
paint_rgb = color_map.get(paint_color, (200, 200, 200))

# -----------------------------
# READ IMAGE
# -----------------------------
img = cv2.imread(room_image_path)

if img is None:
    print("ERROR: Unable to read image")
    sys.exit(1)

# -----------------------------
# WALL DETECTION (NO MASK IMAGE)
# -----------------------------
hsv = cv2.cvtColor(img, cv2.COLOR_BGR2HSV)

# detect light wall-like regions
lower = np.array([0, 0, 150])
upper = np.array([180, 80, 255])

mask = cv2.inRange(hsv, lower, upper)

# -----------------------------
# REALISTIC PAINT APPLY (LAB)
# -----------------------------
lab = cv2.cvtColor(img, cv2.COLOR_BGR2LAB)
l, a, b = cv2.split(lab)

paint_lab = cv2.cvtColor(
    np.uint8([[paint_rgb]]), cv2.COLOR_RGB2LAB
)[0][0]

a = np.where(mask == 255, paint_lab[1], a)
b = np.where(mask == 255, paint_lab[2], b)

final_img = cv2.cvtColor(cv2.merge([l, a, b]), cv2.COLOR_LAB2BGR)

# -----------------------------
# SAVE OUTPUT
# -----------------------------
os.makedirs(os.path.dirname(output_path), exist_ok=True)
cv2.imwrite(output_path, final_img)

print("DONE")
