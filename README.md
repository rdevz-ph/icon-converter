# Icon Converter

A simple PHP web tool to convert any uploaded image into **192×192** and **512×512** PNG icons.  
Useful for Progressive Web Apps (PWAs) or any project that needs standardized app icons.

## ✨ Features
- Upload PNG, JPG, or SVG images
- Auto-centers and pads to square with transparency
- Generates:
  - `icon-192.png`
  - `icon-512.png`
- Saves each conversion into a unique folder under `icons/`
- Live previews and download buttons

## 🚀 Usage
1. Place the project inside your local server (e.g., XAMPP `htdocs/icon-converter`).
2. Open in browser:  
   ```
   http://localhost/icon-converter/
   ```
3. Upload your image and click **Convert**.
4. Download icons or find them inside the `icons/` folder.

## ⚠️ Notes
- Requires PHP with GD extension enabled.
- Generated icons are ignored in Git (`icons/` folder only keeps `.gitkeep`).

## 📝 License
This project is licensed under the **MIT License** — see [LICENSE](LICENSE) for details.
