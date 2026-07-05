# Tour SG — Laravel 13 API + Vue 3 SPA + CMS

Single-page application (Vue 3) trên nền REST API (Laravel 13), kèm CMS quản trị
có phân quyền. Toàn bộ trong một repo, cùng origin.

## Ngăn xếp

- **Backend**: Laravel 13, Sanctum (cookie/session auth), MySQL 8 (Docker).
- **Frontend**: Vue 3, Vue Router, Pinia, axios, Tailwind CSS 4, Vite.

## Database

MySQL 8 chạy bằng Docker Compose ([docker-compose.yml](docker-compose.yml)),
cổng host **3307** (tránh đụng MariaDB của Laradock ở 3306). Dữ liệu lưu trong
volume `tour-db-data`. Kèm **Adminer** để xem DB tại `http://localhost:8082`
(server: `db`, user: `tour`, pass: `secret`).

```bash
docker compose up -d          # khởi động MySQL + Adminer
docker compose down           # dừng (giữ dữ liệu)
docker compose down -v        # dừng + xoá dữ liệu
```

Thông tin kết nối (đã cấu hình sẵn trong `.env`): host `127.0.0.1`, port `3307`,
database `tour`, user `tour`, password `secret`.

## Kiến trúc & Design Patterns (backend)

Luồng request: `Route → Controller (thin) → Service → Repository → Model`, dữ liệu
ra qua `API Resource`.

| Lớp | Vị trí | Pattern |
|-----|--------|---------|
| Form Request | `app/Http/Requests/**` | Validation tách khỏi controller |
| Controller | `app/Http/Controllers/Api/**` | Thin controller, chỉ điều phối |
| Service | `app/Services/**` | Service Layer — nghiệp vụ |
| Repository | `app/Repositories/{Contracts,Eloquent}/**` | Repository + Dependency Inversion |
| DTO | `app/DataTransferObjects/**` | Data Transfer Object (immutable) |
| API Resource | `app/Http/Resources/**` | Presenter/Transformer |
| Policy | `app/Policies/**` | Authorization |
| Enum | `app/Enums/UserRole.php` | Backed enum cho vai trò |
| Middleware | `app/Http/Middleware/EnsureUserHasRole.php` | RBAC theo route (`role:admin`) |

Ràng buộc interface → implementation trong
`app/Providers/RepositoryServiceProvider.php` (đổi tầng lưu trữ ở một nơi).

Frontend cũng có tầng gateway riêng: `resources/js/services/**` (axios) →
`resources/js/stores/**` (Pinia) → components.

## Xác thực & phân quyền

- SPA gọi `GET /sanctum/csrf-cookie` rồi `POST /api/auth/login` (cookie httpOnly).
- Vai trò: `admin`, `editor`, `user`.
  - `editor`+ tạo/sửa tour; chỉ `admin` được xoá; đọc là public.
- Router guard phía Vue phản chiếu đúng quyền của API (`meta.requiresCms`).

### Tài khoản seed

| Email | Mật khẩu | Vai trò |
|-------|----------|---------|
| admin@tour.test | password | admin |
| editor@tour.test | password | editor |
| test@example.com | password | user |

## Chạy dự án

```bash
composer install
npm install
cp .env.example .env && php artisan key:generate   # nếu chưa có .env
docker compose up -d                                # MySQL 8 + Adminer
php artisan migrate:fresh --seed

# Dev (chạy song song PHP + queue + Vite):
composer run dev
# hoặc riêng: php artisan serve  &&  npm run dev
```

Truy cập `http://127.0.0.1:8000`, CMS tại `/login` → `/admin`.

## API

| Method | Endpoint | Quyền |
|--------|----------|-------|
| POST | `/api/auth/register` | public |
| POST | `/api/auth/login` | public |
| POST | `/api/auth/logout` | auth |
| GET | `/api/auth/me` | auth |
| GET | `/api/tours` `?search=&min_days=&per_page=` | public |
| GET | `/api/tours/{tour}` | public |
| POST | `/api/tours` | editor/admin |
| PUT/PATCH | `/api/tours/{tour}` | editor/admin |
| DELETE | `/api/tours/{tour}` | admin |
