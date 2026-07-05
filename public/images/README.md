# Ảnh tĩnh cho giao diện

Đặt ảnh tĩnh (hero, banner, logo, ảnh mẫu…) vào đây.

## Cách dùng trong Vue

Ảnh trong `public/` được phục vụ ở gốc website — tham chiếu bằng đường dẫn tuyệt đối:

```vue
<img src="/images/home/hero.jpg" alt="Hero" />
```

Ví dụ file `public/images/home/hero.jpg`  →  URL `/images/home/hero.jpg`.

## Thư mục gợi ý

- `home/`  — ảnh trang chủ (hero, tour nổi bật, moments…)
- `tours/` — ảnh minh hoạ tour tĩnh
- `blog/`  — ảnh minh hoạ bài viết tĩnh

## Lưu ý

- KHÔNG cần `import`; cứ để `/images/...` trong `<img>` hoặc `:style="background-image"`.
- Ảnh do admin upload (ảnh đại diện tour/bài viết) KHÔNG để ở đây — chúng nằm ở
  `storage/app/public/...` và truy cập qua `/storage/...`.
- Ảnh ở đây được commit vào git (khác với ảnh upload đã bị gitignore).
