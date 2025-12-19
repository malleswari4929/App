import sys
import cv2
import numpy as np
from PIL import Image
import torch
from segment_anything import sam_model_registry, SamAutomaticMaskGenerator

room_path = sys.argv[1]
design_path = sys.argv[2]
output_path = sys.argv[3]

# Load images
room = cv2.imread(room_path)
design = cv2.imread(design_path)

if room is None or design is None:
    raise Exception("Image not found")

# Load SAM
sam = sam_model_registry["vit_h"](
    checkpoint="C:/xampp/htdocs/App/ai_models/sam_vit_h_4b8939.pth"
)
sam.to("cpu")

mask_generator = SamAutomaticMaskGenerator(sam)
masks = mask_generator.generate(design)

# Pick largest mask (usually sofa/furniture area)
largest_mask = max(masks, key=lambda x: x["area"])["segmentation"]

# Create transparent furniture image
rgba = cv2.cvtColor(design, cv2.COLOR_BGR2BGRA)
rgba[:, :, 3] = (largest_mask * 255).astype(np.uint8)

furniture = Image.fromarray(rgba)
furniture = furniture.resize((room.shape[1], room.shape[0]))

room_pil = Image.fromarray(cv2.cvtColor(room, cv2.COLOR_BGR2RGB))
room_pil.paste(furniture, (0, 0), furniture)

room_pil.convert("RGB").save(output_path)

print("SUCCESS")
