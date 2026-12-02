<?php
require_once __DIR__ . '/../../config/config.php';

requireRole('manager');

// Determine the current Section
$section = $_GET['section'] ?? 'students';

// CRUD operations
$action = $_GET['action'] ?? '';

//----------------------------------------------
// STUDENTS ACTIONS
//----------------------------------------------

// Create a new student
if ($section === 'students' && $action === 'create') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $course = trim($_POST['course'] ?? '');

        if ($first_name !== '' && $last_name !== '' && $course !== '') {
            $sql = "
                INSERT INTO students (
                    student_first_name, 
                    student_last_name, 
                    student_course
                ) 
                VALUES (?, ?, ?)
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$first_name, $last_name, $course]);

            $_SESSION['alert'] = 'Student saved successfully.';
            header('Location: index.php?section=students');
            exit;
        }
    }
}

// Update student
if ($section === 'students' && $action === 'update') {
    $student_id = (int) ($_GET['id'] ?? 0);

    // Retrieve Student Information
    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $course = trim($_POST['course'] ?? '');

        if ($first_name !== '' && $last_name !== '' && $course !== '') {
            $sql = "
                UPDATE students
                SET student_first_name = ?, 
                    student_last_name = ?, 
                    student_course = ?
                WHERE student_id = ?
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$first_name, $last_name, $course, $student_id]);

            $_SESSION['alert'] = 'Student updated successfully.';
            header('Location: index.php?section=students');
            exit;
        }
    }
}

// Delete student
if ($section === 'students' && $action === 'delete') {
    $student_id = (int) ($_GET['id'] ?? 0);
    if ($student_id > 0) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM borrows WHERE student_id = ? AND borrow_return_date IS NULL");
        $chk->execute([$student_id]);
        if ($chk->fetchColumn() > 0) {
            $_SESSION['alert'] = 'Cannot delete student: this student currently has an unreturned book.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM students WHERE student_id = ?");
            $stmt->execute([$student_id]);
            $_SESSION['alert'] = 'Student deleted successfully.';
        }
    }
    header('Location: index.php?section=students');
    exit;
}

//----------------------------------------------
// BOOKS ACTIONS
//----------------------------------------------

// Create a new Book
if ($section === 'books' && $action === 'create') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $bookTitle = trim($_POST['book_title'] ?? '');
        $bookAuthor = trim($_POST['book_author'] ?? '');
        $bookCategory = trim($_POST['book_category'] ?? '');

        if ($bookTitle !== '' && $bookAuthor !== '' && $bookCategory !== '') {
            $sql = "
                INSERT INTO books (
                    book_title,
                    book_author,
                    book_category
                )
                VALUES (?, ?, ?)
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$bookTitle, $bookAuthor, $bookCategory]);

            $_SESSION['alert'] = 'Book created successfully.';
            header('Location: index.php?section=books');
            exit;
        }
    }
}

// Update Book
if ($section === 'books' && $action === 'update') {
    $book_id = (int) ($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $bookTitle = trim($_POST['book_title'] ?? '');
        $bookAuthor = trim($_POST['book_author'] ?? '');
        $bookCategory = trim($_POST['book_category'] ?? '');

        if ($bookTitle !== '' && $bookAuthor !== '' && $bookCategory !== '') {
            $sql = "
                UPDATE books
                SET book_title = ?,
                    book_author = ?,
                    book_category = ?
                WHERE book_id = ?
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$bookTitle, $bookAuthor, $bookCategory, $book_id]);

            $_SESSION['alert'] = 'Book updated successfully.';
            header('Location: index.php?section=books');
            exit;
        }
    }
}

// Delete Book
if ($section === 'books' && $action === 'delete') {
    $book_id = (int) ($_GET['id'] ?? 0);
    if ($book_id > 0) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM borrows WHERE book_id = ? AND borrow_return_date IS NULL");
        $chk->execute([$book_id]);
        if ($chk->fetchColumn() > 0) {
            $_SESSION['alert'] = 'Cannot delete book: this book is currently borrowed.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM books WHERE book_id = ?");
            $stmt->execute([$book_id]);
            $_SESSION['alert'] = 'Book deleted successfully.';
        }
    }
    header('Location: index.php?section=books');
    exit;
}

//----------------------------------------------
// BORROWS ACTIONS
//----------------------------------------------

// Borrow A Book
if ($section === 'borrows' && $action === 'create') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $bookId = (int) ($_POST['book_id'] ?? 0);

        if ($studentId > 0 && $bookId > 0) {
            // Check if student has an unreturned book
            $stmt = $pdo->prepare("
                SELECT borrow_id
                FROM borrows
                WHERE student_id = ?
                AND borrow_return_date IS NULL
                LIMIT 1
            ");
            $stmt->execute([$studentId]);
            $studentBorrow = $stmt->fetch();

            if ($studentBorrow) {
                $_SESSION['alert'] = 'This student cannot borrow another book because a previous book has not been returned.';
            } else {
                // Check if book is already borrowed
                $stmt = $pdo->prepare("
                    SELECT borrow_id
                    FROM borrows
                    WHERE book_id = ?
                    AND borrow_return_date IS NULL
                    LIMIT 1
                ");
                $stmt->execute([$bookId]);
                $bookBorrow = $stmt->fetch();

                if ($bookBorrow) {
                    $_SESSION['alert'] = 'This book cannot be borrowed because it has not been returned.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO borrows (
                            student_id,
                            book_id,
                            borrow_date
                        )
                        VALUES (?, ?, NOW())
                    ");
                    $stmt->execute([$studentId, $bookId]);

                    $_SESSION['alert'] = 'Book borrowed successfully.';
                }
            }

            header("Location: index.php?section=borrows");
            exit;
        }
    }
}

// Return A Book
if ($section === 'borrows' && $action === 'update') {
    $borrowId = (int) ($_GET['id'] ?? 0);
    if ($borrowId > 0) {
        $stmt = $pdo->prepare("
            UPDATE borrows
            SET borrow_return_date = NOW()
            WHERE borrow_id = ?
              AND borrow_return_date IS NULL
        ");
        $stmt->execute([$borrowId]);

        $_SESSION['alert'] = 'Book returned successfully.';
        header("Location: index.php?section=borrows");
        exit;
    }
}

//----------------------------------------------
// DATA FETCHING FOR CURRENT VIEW
//----------------------------------------------

$students = [];
$books = [];
$borrows = [];

if ($section === 'students') {
    $stmt = $pdo->query("SELECT * FROM students ORDER BY student_id DESC");
    $students = $stmt->fetchAll();
}

if ($section === 'books') {
    $stmt = $pdo->query("SELECT * FROM books ORDER BY book_id DESC");
    $books = $stmt->fetchAll();
}

if ($section === 'borrows') {
    // Borrow records for list view
    $stmt = $pdo->query("
        SELECT
            borrows.borrow_id,
            borrows.student_id,
            students.student_first_name,
            students.student_last_name,
            borrows.book_id,
            books.book_title,
            borrows.borrow_date,
            borrows.borrow_return_date
        FROM borrows
        INNER JOIN students ON borrows.student_id = students.student_id
        INNER JOIN books ON borrows.book_id = books.book_id
        ORDER BY borrows.borrow_id DESC
    ");
    $borrows = $stmt->fetchAll();

    // Books and Students for the Borrow form
    $stmt = $pdo->query("SELECT book_id, book_title, book_author FROM books ORDER BY book_title");
    $books = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT student_id, student_first_name, student_last_name FROM students ORDER BY student_first_name, student_last_name");
    $students = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System</title>
</head>
<body>
    <h1>Simple Library System</h1>
    <p>Logged in as: <strong><?= htmlspecialchars($_SESSION['user_username'] ?? 'Manager') ?></strong> (Manager)</p>

    <nav>
        <a href="index.php?section=students">Students</a> |
        <a href="index.php?section=books">Books</a> |
        <a href="index.php?section=borrows">Borrows</a> |
        <a href="../auth/signout.php">Sign Out</a>
    </nav>
    <hr>

    <!-- STUDENTS SECTION -->
    <?php if ($section === 'students'): ?>
        <h2>Students</h2>
        <p>
            <a href="index.php?section=students&action=create">Add New Student</a>
        </p>

        <?php if ($action === 'create'): ?>
            <h3>Add New Student</h3>
            <form method="POST">
                <p>
                    <label>First Name:</label><br>
                    <input type="text" id="first_name" name="first_name" required>
                </p>
                <p>
                    <label>Last Name:</label><br>
                    <input type="text" id="last_name" name="last_name" required>
                </p>
                <p>
                    <label>Course:</label><br>
                    <input type="text" id="course" name="course" required>
                </p>
                <button type="submit">Save</button>
                <a href="index.php?section=students">Cancel</a>
            </form>

        <?php elseif ($action === 'update' && !empty($student)): ?>
            <h3>Update Student</h3>
            <form method="POST">
                <p>
                    <label>First Name:</label><br>
                    <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($student['student_first_name']) ?>" required>
                </p>
                <p>
                    <label>Last Name:</label><br>
                    <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($student['student_last_name']) ?>" required>
                </p>
                <p>
                    <label>Course:</label><br>
                    <input type="text" id="course" name="course" value="<?= htmlspecialchars($student['student_course']) ?>" required>
                </p>
                <button type="submit">Update</button>
                <a href="index.php?section=students">Cancel</a>
            </form>

        <?php else: ?>
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Course</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="6" style="text-align: center;">No students found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $s): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['student_id']) ?></td>
                                <td><?= htmlspecialchars($s['student_first_name']) ?></td>
                                <td><?= htmlspecialchars($s['student_last_name']) ?></td>
                                <td><?= htmlspecialchars($s['student_course']) ?></td>
                                <td><?= htmlspecialchars($s['student_created_at']) ?></td>
                                <td>
                                    <a href="index.php?section=students&action=update&id=<?= $s['student_id'] ?>">Edit</a>
                                    |
                                    <a href="index.php?section=students&action=delete&id=<?= $s['student_id'] ?>" onclick="return confirm('Are you sure you want to delete this student?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <!-- BOOKS SECTION -->
    <?php if ($section === 'books'): ?>
        <h2>Books</h2>
        <p>
            <a href="index.php?section=books&action=create">Add New Book</a>
        </p>

        <?php if ($action === 'create'): ?>
            <h3>Add New Book</h3>
            <form method="POST">
                <p>
                    <label>Book Title:</label><br>
                    <input type="text" name="book_title" required>
                </p>
                <p>
                    <label>Book Author:</label><br>
                    <input type="text" name="book_author" required>
                </p>
                <p>
                    <label>Book Category:</label><br>
                    <input type="text" name="book_category" required>
                </p>
                <button type="submit">Save</button>
                <a href="index.php?section=books">Cancel</a>
            </form>

        <?php elseif ($action === 'update' && !empty($book)): ?>
            <h3>Update Book</h3>
            <form method="POST">
                <p>
                    <label>Book Title:</label><br>
                    <input type="text" name="book_title" value="<?= htmlspecialchars($book['book_title']) ?>" required>
                </p>
                <p>
                    <label>Book Author:</label><br>
                    <input type="text" name="book_author" value="<?= htmlspecialchars($book['book_author']) ?>" required>
                </p>
                <p>
                    <label>Book Category:</label><br>
                    <input type="text" name="book_category" value="<?= htmlspecialchars($book['book_category']) ?>" required>
                </p>
                <button type="submit">Update</button>
                <a href="index.php?section=books">Cancel</a>
            </form>

        <?php else: ?>
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Book Title</th>
                        <th>Book Author</th>
                        <th>Book Category</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($books)): ?>
                        <tr><td colspan="6" style="text-align: center;">No books found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($books as $b): ?>
                            <tr>
                                <td><?= htmlspecialchars($b['book_id']) ?></td>
                                <td><?= htmlspecialchars($b['book_title']) ?></td>
                                <td><?= htmlspecialchars($b['book_author']) ?></td>
                                <td><?= htmlspecialchars($b['book_category']) ?></td>
                                <td><?= htmlspecialchars($b['book_created_at']) ?></td>
                                <td>
                                    <a href="index.php?section=books&action=update&id=<?= $b['book_id'] ?>">Edit</a>
                                    |
                                    <a href="index.php?section=books&action=delete&id=<?= $b['book_id'] ?>" onclick="return confirm('Are you sure you want to delete this book?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <!-- BORROWS SECTION -->
    <?php if ($section === 'borrows'): ?>
        <h2>Borrows</h2>
        <p>
            <a href="index.php?section=borrows&action=create">Borrow A Book</a>
        </p>

        <?php if ($action === 'create'): ?>
            <h3>Borrow A Book</h3>
            <form method="POST">
                <p>
                    <label>Student:</label><br>
                    <select name="student_id" required>
                        <option value="">--Select Student--</option>
                        <?php foreach ($students as $st): ?>
                            <option value="<?= $st['student_id'] ?>">
                                <?= htmlspecialchars($st['student_first_name'] . ' ' . $st['student_last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label>Book:</label><br>
                    <select name="book_id" required>
                        <option value="">--Select Book--</option>
                        <?php foreach ($books as $bk): ?>
                            <option value="<?= $bk['book_id'] ?>">
                                <?= htmlspecialchars($bk['book_title'] . ' - ' . $bk['book_author']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <button type="submit">Borrow</button>
                <a href="index.php?section=borrows">Cancel</a>
            </form>

        <?php else: ?>
            <table border="1" cellpadding="6" cellspacing="0">
                <thead>
                    <tr>
                        <th>Borrow ID</th>
                        <th>Student Name</th>
                        <th>Book Title</th>
                        <th>Borrow Date</th>
                        <th>Book Return Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($borrows)): ?>
                        <tr><td colspan="7" style="text-align: center;">No borrow records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($borrows as $bw): ?>
                            <tr>
                                <td><?= htmlspecialchars($bw['borrow_id']) ?></td>
                                <td><?= htmlspecialchars($bw['student_first_name'] . ' ' . $bw['student_last_name']) ?></td>
                                <td><?= htmlspecialchars($bw['book_title']) ?></td>
                                <td><?= htmlspecialchars($bw['borrow_date']) ?></td>
                                <td>
                                    <?php if ($bw['borrow_return_date'] === null): ?>
                                        Not Returned
                                    <?php else: ?>
                                        <?= htmlspecialchars($bw['borrow_return_date']) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($bw['borrow_return_date'] === null): ?>
                                        <span>Borrowed</span>
                                    <?php else: ?>
                                        <span>Returned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($bw['borrow_return_date'] === null): ?>
                                        <a href="index.php?section=borrows&action=update&id=<?= $bw['borrow_id'] ?>">Return</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['alert'])): ?>
        <script>
            alert(<?= json_encode($_SESSION['alert']) ?>);
        </script>
        <?php unset($_SESSION['alert']); ?>
    <?php endif; ?>

</body>
</html>