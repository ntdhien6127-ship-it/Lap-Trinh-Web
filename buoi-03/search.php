<?php
// Mã hóa dữ liệu khi hiển thị ra HTML để tránh XSS.
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Chỉ nhận văn bản, không chấp nhận dữ liệu gửi dưới dạng mảng.
function readValue(array $source, string $field, array &$errors): string
{
    $input = $source[$field] ?? '';
    if (!is_string($input)) {
        $errors[$field] = 'Dữ liệu không hợp lệ.';
        return '';
    }

    $value = trim($input);
    if (preg_match('//u', $value) !== 1 || strpos($value, "\0") !== false) {
        $errors[$field] = 'Dữ liệu chứa ký tự không hợp lệ.';
    }

    return $value;
}

// Đếm ký tự Unicode, bao gồm tiếng Việt.
function characterCount(string $value): int
{
    $count = preg_match_all('/./us', $value);
    return $count === false ? -1 : $count;
}

function oldValue(array $values, string $field): string
{
    return e(substr($values[$field], 0, 8000));
}

function fieldError(array $errors, string $field): void
{
    if (isset($errors[$field])) {
        echo '<small class="field-error" role="alert">' . e($errors[$field]) . '</small>';
    }
}

$categories = ['Công nghệ thông tin', 'Văn học', 'Kinh tế'];
$statuses = ['Còn sách', 'Đang mượn'];
$errors = [];
$values = [];

foreach (['keyword', 'category', 'status'] as $field) {
    $values[$field] = readValue($_GET, $field, $errors);
}

// Từ khóa có thể để trống. Chỉ kiểm tra độ dài và dữ liệu bất thường.
if (!isset($errors['keyword']) && characterCount($values['keyword']) > 100) {
    $errors['keyword'] = 'Từ khóa không được vượt quá 100 ký tự.';
}

if (!isset($errors['category']) && $values['category'] !== ''
    && !in_array($values['category'], $categories, true)) {
    $errors[$field] = 'Danh mục không hợp lệ.';
}

if (!isset($errors['status']) && $values['status'] !== ''
    && !in_array($values['status'], $statuses, true)) {
    $errors['status'] = 'Trạng thái không hợp lệ.';
}

// Dữ liệu minh họa của form buổi 2, chưa truy vấn MySQL: [Mã sách, Mã bản sao, Tên sách, Tác giả, Danh mục, Trạng thái]
$books = [
    ['S001', 'BS-S001-01', 'Lập trình PHP', 'Nguyễn Văn A', 'Công nghệ thông tin', 'Còn sách'],
    ['S001', 'BS-S001-02', 'Lập trình PHP', 'Nguyễn Văn A', 'Công nghệ thông tin', 'Đang mượn'],
    ['S002', 'BS-S002-01', 'Cơ sở dữ liệu', 'Trần Văn B', 'Công nghệ thông tin', 'Đang mượn'],
    ['S003', 'BS-S003-01', 'Dế Mèn phiêu lưu ký', 'Tô Hoài', 'Văn học', 'Còn sách'],
    ['S004', 'BS-S004-01', 'Kinh tế học đại cương', 'Tác giả minh họa', 'Kinh tế', 'Còn sách']
];

$results = [];

// Tìm kiếm đa tiêu chí tại server, không phân biệt chữ hoa/thường.
if (!$errors) {
    foreach ($books as $book) {
        $matchesKeyword = $values['keyword'] === '';
        if (!$matchesKeyword) {
            // preg_quote để từ khóa được hiểu là văn bản, không phải biểu thức chính quy.
            $pattern = '/' . preg_quote($values['keyword'], '/') . '/iu';
            foreach ([$book[0], $book[1], $book[2], $book[3]] as $text) {
                if (preg_match($pattern, $text) === 1) {
                    $matchesKeyword = true;
                    break;
                }
            }
        }

        $matchesCategory = $values['category'] === '' || $book[4] === $values['category'];
        $matchesStatus = $values['status'] === '' || $book[5] === $values['status'];

        if ($matchesKeyword && $matchesCategory && $matchesStatus) {
            $results[] = $book;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Tra cứu sách | Mini Library</title>
        <link rel="stylesheet" href="public/css/library.css">
        <style>
            .field-error { display: block; color: #a32c29; margin-top: 6px; font-size: 12px; }
            input.invalid, select.invalid, textarea.invalid { border-color: #b6534f; background: #fffafa; }
            .success-box { padding: 12px; margin-top: 16px; background: #e7f2e8; color: #286440; border: 1px solid #b5d1bb; border-radius: 6px; }
        </style>
    </head>
    <body>
        <!-- Thanh điều hướng dùng chung -->
        <aside class="sidebar">
            <a class="brand" href="dashboard.php">
                <span class="brand-icon">▤</span>
                <div><strong>Mini Library</strong><small>ĐẠI HỌC THỦ ĐÔ HÀ NỘI</small></div>
            </a>
            <div class="nav-label">QUẢN LÝ THƯ VIỆN</div>
            <nav>
                <a href="dashboard.php" class=""><span class="nav-icon">⌂</span>Tổng quan</a>
                <a href="book-form.php" class=""><span class="nav-icon">▤</span>Quản lý sách</a>
                <a href="search.php" class="active"><span class="nav-icon">⌕</span>Tra cứu sách</a>
                <a href="borrow.php" class=""><span class="nav-icon">↗</span>Mượn sách</a>
                <a href="return.php" class=""><span class="nav-icon">↙</span>Trả sách</a>
                <a href="about.php"><span class="nav-icon">◎</span>Giới thiệu nhóm</a>
                <a href="login.php"><span class="nav-icon">↪</span>Về đăng nhập</a>
            </nav>
            <div class="side-bottom">Nhóm 3 · CNTT D2025A<br>Phiên bản thiết kế học phần</div>
        </aside>
        <div class="main">
            <!-- Thanh thông tin phía trên -->
            <header class="topbar">
                <div class="crumb">Thư viện / <b>Tra cứu sách</b></div>
                <div class="user">
                    <div class="avatar">TL</div>
                    <div><b>Thủ thư</b><small>Tài khoản minh họa</small></div>
                </div>
            </header>
            <!-- Nội dung chính của trang -->
            <main class="content">
                <div class="heading">
                    <div>
                        <h1>Tra cứu sách</h1>
                        <p class="muted">Tìm sách theo tên, tác giả, mã bản sao, danh mục và tình trạng bản sao.</p>
                    </div>
                    <span class="tag">Validation PHP · Buổi 3</span>
                </div>
                <section class="panel">
                    <div class="panel-head"><h2>Bộ lọc tìm kiếm</h2></div>
                    <div class="panel-body">
                        <!-- Tra cứu chỉ đọc dữ liệu nên dùng GET. -->
                        <form id="search" method="get" novalidate>
                            <div class="filters">
                                <div class="field">
                                    <label for="keyword">Từ khóa</label>
                                    <input id="keyword" name="keyword" type="search" placeholder="Tên sách, tác giả, mã sách, mã bản sao..."
                                           value="<?= oldValue($values, 'keyword') ?>"
                                           class="<?= isset($errors['keyword']) ? 'invalid' : '' ?>">
                                    <?php fieldError($errors, 'keyword'); ?>
                                </div>
                                <div class="field">
                                    <label for="category">Danh mục</label>
                                    <select id="category" name="category" class="<?= isset($errors['category']) ? 'invalid' : '' ?>">
                                        <option value="">Tất cả</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?= e($category) ?>" <?= $values['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php fieldError($errors, 'category'); ?>
                                </div>
                                <div class="field">
                                    <label for="status">Trạng thái</label>
                                    <select id="status" name="status" class="<?= isset($errors['status']) ? 'invalid' : '' ?>">
                                        <option value="">Tất cả</option>
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?= e($status) ?>" <?= $values['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php fieldError($errors, 'status'); ?>
                                </div>
                                <button class="btn" type="submit">Tìm kiếm</button>
                            </div>
                            <div class="actions">
                                <a class="btn secondary" href="search.php">Xóa bộ lọc</a>
                            </div>
                        </form>
                    </div>
                </section>
                <section class="panel">
                    <div class="panel-head">
                        <h2>Danh sách bản sao sách</h2>
                        <span class="muted"><?= $errors ? 'Bộ lọc chưa hợp lệ' : count($results) . ' bản sao' ?></span>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Mã sách</th><th>Mã bản sao</th><th>Tên sách</th><th>Tác giả</th><th>Danh mục</th><th>Trạng thái</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $book): ?>
                                    <tr>
                                        <td><?= e($book[0]) ?></td>
                                        <td><?= e($book[1]) ?></td>
                                        <td><span class="book-icon">▤</span><strong><?= e($book[2]) ?></strong></td>
                                        <td><?= e($book[3]) ?></td>
                                        <td><?= e($book[4]) ?></td>
                                        <td><span class="status <?= $book[5] === 'Đang mượn' ? 'amber' : '' ?>"><?= e($book[5]) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($errors): ?>
                        <div class="panel-body">Vui lòng sửa các lỗi bộ lọc để tìm kiếm.</div>
                    <?php elseif (!$results): ?>
                        <div class="panel-body">Không tìm thấy sách phù hợp.</div>
                    <?php endif; ?>
                </section>
                <section class="panel">
    <div class="panel-head"><h2>Lưu ý nghiệp vụ</h2></div>
    <div class="panel-body">
        <ul class="muted">
            <li>Từ khóa tìm kiếm tối đa 100 ký tự; danh mục và trạng thái chỉ nhận giá trị hợp lệ.</li>
            <li>Tra cứu theo từng bản sao: một mã bản sao đang mượn không loại trừ các bản sao còn lại của cùng đầu sách.</li>
            <li>Bản demo Buổi 3 dùng dữ liệu minh họa, chưa đồng bộ trực tiếp với CSDL mượn/trả.</li>
        </ul>
    </div>
</section>
            </main>
            <!-- Thông tin cuối trang -->
            <footer class="footer">© 2026 Mini Library · Nhóm 3 · CNTT D2025A</footer>
        </div>
    </body>
</html>