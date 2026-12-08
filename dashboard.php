<?php
session_start();
require_once 'db/connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Handle CRUD Operations
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'add') {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $priority = $_POST['priority'];
        $due_date = $_POST['due_date'];
        $status = $_POST['status'];

        if (!empty($title)) {
            $stmt = $conn->prepare("INSERT INTO tasks (user_id, title, description, priority, due_date, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $user_id, $title, $description, $priority, $due_date, $status);
            if ($stmt->execute()) {
                $success = "Tugas berhasil ditambahkan!";
            } else {
                $error = "Gagal menambahkan tugas.";
            }
            $stmt->close();
        } else {
            $error = "Judul tugas tidak boleh kosong.";
        }
    } elseif ($action == 'edit') {
        $task_id = $_POST['task_id'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $priority = $_POST['priority'];
        $due_date = $_POST['due_date'];
        $status = $_POST['status'];

        if (!empty($title)) {
            $stmt = $conn->prepare("UPDATE tasks SET title = ?, description = ?, priority = ?, due_date = ?, status = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("sssssii", $title, $description, $priority, $due_date, $status, $task_id, $user_id);
            if ($stmt->execute()) {
                $success = "Tugas berhasil diperbarui!";
            } else {
                $error = "Gagal memperbarui tugas.";
            }
            $stmt->close();
        } else {
            $error = "Judul tugas tidak boleh kosong.";
        }
    }
}

if (isset($_GET['delete'])) {
    $task_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $task_id, $user_id);
    if ($stmt->execute()) {
        $success = "Tugas berhasil dihapus!";
    }
    $stmt->close();
}

// Filters & Search
$search = $_GET['search'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_priority = $_GET['priority'] ?? '';

$query = "SELECT * FROM tasks WHERE user_id = ?";
$params = [$user_id];
$types = "i";

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR description LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if (!empty($filter_status)) {
    $query .= " AND status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if (!empty($filter_priority)) {
    $query .= " AND priority = ?";
    $params[] = $filter_priority;
    $types .= "s";
}

$query .= " ORDER BY due_date ASC, id DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Summary statistics
$stats_stmt = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(status = 'Belum') as belum,
    SUM(status = 'Sedang') as sedang,
    SUM(status = 'Selesai') as selesai
    FROM tasks WHERE user_id = ?");
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
$stats_stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - TaskFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">
    <!-- Navbar -->
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="bg-indigo-600 text-white p-2 rounded-lg font-bold"><i class="fa-solid fa-list-check"></i></div>
                <span class="text-xl font-bold text-indigo-600 tracking-tight">TaskFlow</span>
            </div>
            <div class="flex items-center space-x-4">
                <span class="text-sm font-medium text-slate-600">Halo, <strong><?= htmlspecialchars($user_name) ?></strong></span>
                <a href="logout.php" class="px-4 py-2 bg-red-50 hover:bg-red-100 text-red-600 text-sm font-medium rounded-lg transition"><i class="fa-solid fa-right-from-bracket mr-2"></i>Keluar</a>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php if (!empty($success)): ?>
            <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 text-sm rounded-r-lg shadow-sm">
                <?= $success ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 text-sm rounded-r-lg shadow-sm">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-400 uppercase tracking-wider">Total Tugas</p>
                    <h3 class="text-3xl font-extrabold text-slate-700 mt-1"><?= $stats['total'] ?? 0 ?></h3>
                </div>
                <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center text-xl"><i class="fa-solid fa-folder"></i></div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-amber-500 uppercase tracking-wider">Belum</p>
                    <h3 class="text-3xl font-extrabold text-slate-700 mt-1"><?= $stats['belum'] ?? 0 ?></h3>
                </div>
                <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center text-xl"><i class="fa-solid fa-clock"></i></div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-blue-500 uppercase tracking-wider">Sedang</p>
                    <h3 class="text-3xl font-extrabold text-slate-700 mt-1"><?= $stats['sedang'] ?? 0 ?></h3>
                </div>
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center text-xl"><i class="fa-solid fa-spinner"></i></div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-emerald-500 uppercase tracking-wider">Selesai</p>
                    <h3 class="text-3xl font-extrabold text-slate-700 mt-1"><?= $stats['selesai'] ?? 0 ?></h3>
                </div>
                <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl"><i class="fa-solid fa-circle-check"></i></div>
            </div>
        </div>

        <!-- Action Bar & Filters -->
        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm mb-8 flex flex-col md:flex-row items-center justify-between gap-4">
            <form method="GET" class="flex flex-wrap items-center gap-3 w-full md:w-auto flex-1">
                <div class="relative flex-1 min-w-[200px]">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i class="fa-solid fa-search"></i></span>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari tugas..." class="w-full pl-10 pr-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>
                <select name="status" class="px-4 py-2.5 rounded-lg border border-slate-200 text-sm bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="Belum" <?= $filter_status == 'Belum' ? 'selected' : '' ?>>Belum</option>
                    <option value="Sedang" <?= $filter_status == 'Sedang' ? 'selected' : '' ?>>Sedang</option>
                    <option value="Selesai" <?= $filter_status == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                </select>
                <select name="priority" class="px-4 py-2.5 rounded-lg border border-slate-200 text-sm bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    <option value="">Semua Prioritas</option>
                    <option value="Rendah" <?= $filter_priority == 'Rendah' ? 'selected' : '' ?>>Rendah</option>
                    <option value="Sedang" <?= $filter_priority == 'Sedang' ? 'selected' : '' ?>>Sedang</option>
                    <option value="Tinggi" <?= $filter_priority == 'Tinggi' ? 'selected' : '' ?>>Tinggi</option>
                </select>
                <button type="submit" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg transition"><i class="fa-solid fa-filter mr-2"></i>Filter</button>
                <?php if (!empty($search) || !empty($filter_status) || !empty($filter_priority)): ?>
                    <a href="dashboard.php" class="text-sm text-red-600 hover:underline">Reset</a>
                <?php endif; ?>
            </form>
            <button onclick="openAddModal()" class="w-full md:w-auto px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm rounded-lg shadow-md transition flex items-center justify-center">
                <i class="fa-solid fa-plus mr-2"></i>Tambah Tugas
            </button>
        </div>

        <!-- Task List / Grid -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-800">Daftar Tugas Anda</h2>
                <span class="text-sm text-slate-400"><?= $result->num_rows ?> tugas ditemukan</span>
            </div>

            <?php if ($result->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-400 uppercase text-xs font-semibold tracking-wider border-b border-slate-100">
                                <th class="py-4 px-6">Judul & Deskripsi</th>
                                <th class="py-4 px-6">Prioritas</th>
                                <th class="py-4 px-6">Tenggat Waktu</th>
                                <th class="py-4 px-6">Status</th>
                                <th class="py-4 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-4 px-6">
                                        <div class="font-bold text-slate-800"><?= htmlspecialchars($row['title']) ?></div>
                                        <div class="text-slate-500 text-xs mt-0.5 line-clamp-1"><?= htmlspecialchars($row['description']) ?></div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <?php 
                                            $p_color = 'bg-slate-100 text-slate-700';
                                            if ($row['priority'] == 'Tinggi') $p_color = 'bg-red-50 text-red-600 border border-red-100';
                                            elseif ($row['priority'] == 'Sedang') $p_color = 'bg-amber-50 text-amber-600 border border-amber-100';
                                            elseif ($row['priority'] == 'Rendah') $p_color = 'bg-emerald-50 text-emerald-600 border border-emerald-100';
                                        ?>
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $p_color ?>"><?= $row['priority'] ?></span>
                                    </td>
                                    <td class="py-4 px-6 text-slate-600 font-medium">
                                        <i class="fa-regular fa-calendar mr-1.5 text-slate-400"></i><?= $row['due_date'] ?>
                                    </td>
                                    <td class="py-4 px-6">
                                        <?php 
                                            $s_color = 'bg-slate-100 text-slate-700';
                                            if ($row['status'] == 'Selesai') $s_color = 'bg-emerald-50 text-emerald-600 border border-emerald-100';
                                            elseif ($row['status'] == 'Sedang') $s_color = 'bg-blue-50 text-blue-600 border border-blue-100';
                                            elseif ($row['status'] == 'Belum') $s_color = 'bg-amber-50 text-amber-600 border border-amber-100';
                                        ?>
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $s_color ?>"><?= $row['status'] ?></span>
                                    </td>
                                    <td class="py-4 px-6 text-right space-x-2">
                                        <button onclick='openEditModal(<?= json_encode($row) ?>)' class="p-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-600 rounded-lg transition" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button>
                                        <a href="dashboard.php?delete=<?= $row['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus tugas ini?')" class="p-2 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg transition inline-block" title="Hapus"><i class="fa-solid fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-12 text-center">
                    <div class="text-slate-300 text-5xl mb-3"><i class="fa-regular fa-folder-open"></i></div>
                    <p class="text-slate-500 font-medium">Belum ada tugas ditemukan.</p>
                    <p class="text-slate-400 text-sm mt-1">Mulai buat tugas baru untuk meningkatkan produktivitas Anda!</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal Tambah / Edit -->
    <div id="taskModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 transform transition-all">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                <h3 id="modalTitle" class="text-lg font-bold text-slate-800">Tambah Tugas Baru</h3>
                <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>
            <form id="taskForm" method="POST" class="space-y-4">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="task_id" id="taskId">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Judul Tugas</label>
                    <input type="text" name="title" id="taskTitle" required class="w-full px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Deskripsi</label>
                    <textarea name="description" id="taskDesc" rows="3" class="w-full px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Prioritas</label>
                        <select name="priority" id="taskPriority" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 text-sm bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            <option value="Rendah">Rendah</option>
                            <option value="Sedang" selected>Sedang</option>
                            <option value="Tinggi">Tinggi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Tenggat Waktu</label>
                        <input type="date" name="due_date" id="taskDueDate" required class="w-full px-3 py-2.5 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Status</label>
                        <select name="status" id="taskStatus" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 text-sm bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            <option value="Belum">Belum</option>
                            <option value="Sedang">Sedang</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100 mt-6">
                    <button type="button" onclick="closeModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-lg transition">Batal</button>
                    <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-md transition">Simpan Tugas</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('taskModal');
        const modalTitle = document.getElementById('modalTitle');
        const formAction = document.getElementById('formAction');
        const taskId = document.getElementById('taskId');
        const taskTitle = document.getElementById('taskTitle');
        const taskDesc = document.getElementById('taskDesc');
        const taskPriority = document.getElementById('taskPriority');
        const taskDueDate = document.getElementById('taskDueDate');
        const taskStatus = document.getElementById('taskStatus');

        function openAddModal() {
            modalTitle.innerText = "Tambah Tugas Baru";
            formAction.value = "add";
            taskId.value = "";
            taskTitle.value = "";
            taskDesc.value = "";
            taskPriority.value = "Sedang";
            taskDueDate.value = new Date().toISOString().split('T')[0];
            taskStatus.value = "Belum";
            modal.classList.remove('hidden');
        }

        function openEditModal(task) {
            modalTitle.innerText = "Edit Tugas";
            formAction.value = "edit";
            taskId.value = task.id;
            taskTitle.value = task.title;
            taskDesc.value = task.description;
            taskPriority.value = task.priority;
            taskDueDate.value = task.due_date;
            taskStatus.value = task.status;
            modal.classList.remove('hidden');
        }

        function closeModal() {
            modal.classList.add('hidden');
        }
    </script>
</body>
</html>
