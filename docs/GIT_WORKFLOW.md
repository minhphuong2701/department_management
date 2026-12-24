# Workvia — Quy trình làm việc với Git (Git Workflow)

> Áp dụng mô hình **Git Flow rút gọn** cho nhóm 6 thành viên (TV1–TV6) trong 6 tuần.

---

## 1. Cấu trúc nhánh (Branching Strategy)

| Nhánh | Mục đích | Quy tắc |
| :--- | :--- | :--- |
| `main` | Phiên bản ổn định dùng để demo & bàn giao | **Không push trực tiếp.** Chỉ merge từ `develop` khi đã kiểm thử ổn định. |
| `develop` | Nhánh tích hợp mã nguồn chung của cả nhóm | Chỉ nhận code qua **Pull Request** từ `feature/*` hoặc `fix/*`. |
| `feature/<task-id>-<mo-ta>` | Phát triển chức năng mới | Luôn tạo từ `develop` mới nhất. Ví dụ: `feature/W1-2-department-crud`. |
| `fix/<task-id>-<mo-ta>` | Sửa lỗi | Tạo từ `develop` mới nhất. Ví dụ: `fix/W3-4-task-status-transition`. |

---

## 2. Quy trình thực hiện một Task

```powershell
# 1. Đồng bộ nhánh develop trước khi bắt đầu
git checkout develop
git pull origin develop

# 2. Tạo nhánh làm việc mới gắn với mã task
git checkout -b feature/W2-1-account-management

# 3. Code, chạy test & kiểm tra định dạng
php artisan test
npm.cmd run build

# 4. Kiểm tra kỹ các file thay đổi trước khi commit
git status
git diff

# 5. Stage chính xác từng file/thư mục thuộc phạm vi task và commit
git add app/Http/Controllers/Admin/ ...
git commit -m "feat(W2-1): implement account provisioning and lock flow"

# 6. Push nhánh feature và tạo Pull Request vào develop
git push -u origin feature/W2-1-account-management
```

### Quy tắc Pull Request (PR)
- Mọi PR đều nhắm vào **`develop`**, không nhắm vào `main`.
- Tối thiểu **1 thành viên khác review và approve** trước khi merge.
- Mô tả PR cần nêu rõ: mã Task, mã FR/NFR liên quan, các file đã sửa và kết quả chạy `php artisan test`.

---

## 3. Quy ước Commit Message

Định dạng: `<type>(<task-id>): <short imperative summary in English>`

| Type | Khi nào sử dụng | Ví dụ |
| :--- | :--- | :--- |
| `feat` | Thêm tính năng nghiệp vụ mới | `feat(W1-1): implement user authentication` |
| `fix` | Sửa lỗi | `fix(W2-3): correct department task status` |
| `refactor` | Tái cấu trúc không đổi hành vi | `refactor(W1-2): simplify employee service` |
| `docs` | Cập nhật tài liệu | `docs(W1-1): document project architecture` |
| `test` | Thêm hoặc cập nhật test | `test(W1-1): add authentication tests` |
| `chore` | Cấu hình, công cụ, cấu trúc dự án | `chore(W1-1): configure development environment` |

---

## 4. Những thứ TUYỆT ĐỐI KHÔNG commit

- `.env`, `.env.local`, `.env.backup` và mọi mật khẩu / token / API key.
- `vendor/`, `node_modules/`, `public/build/`.
- File log (`storage/logs/*.log`), file SQLite tạm (`database/*.sqlite`), database dump (`.sql`).
- File cấu hình IDE cá nhân (`.vscode/`, `.idea/`) và local index CodeGraph (`.codegraph/`).

---

## 5. Xử lý xung đột (Merge Conflict) an toàn

```powershell
# Cập nhật develop mới nhất
git fetch origin

# Đứng trên nhánh feature của bạn và merge develop vào
git checkout feature/<your-branch>
git merge origin/develop

# Nếu có conflict:
# 1. Mở các file báo conflict, trao đổi với chủ sở hữu module liên quan nếu nằm ngoài phạm vi của bạn.
# 2. Giải quyết thủ công, tuyệt đối không chọn bừa "Accept Current/Incoming" làm mất code đồng đội.
# 3. Chạy lại php artisan test và npm.cmd run build.
# 4. Stage các file đã xử lý và hoàn tất merge commit:
git add <resolved-files>
git commit
```

**Lệnh bị cấm trên nhánh chung:** Không dùng `git push --force`, `git reset --hard` trên nhánh đã push hoặc chia sẻ với nhóm.
