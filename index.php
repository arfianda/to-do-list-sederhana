<?php

include 'databaseconnect.php';



// 1. LOGIKA UNTUK MENAMBAH TUGAS BARU (INSERT)

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_task'])) {

  $todolist_id = $_POST['todolist_id'];

  $title = $koneksi->real_escape_string($_POST['title']);

  $description = $koneksi->real_escape_string($_POST['description']);

  $priority = (int)$_POST['priority'];

  $dueDate = $_POST['dueDate'];



  if (!empty($title) && !empty($todolist_id)) {

    $sql_insert = "INSERT INTO task (todolist_id, title, description, dueDate, isCompleted, priority, createdAt, updatedAt)

                       VALUES ('$todolist_id', '$title', '$description', '$dueDate', 0, '$priority', NOW(), NOW())";



    if ($koneksi->query($sql_insert) === TRUE) {
      // Redirect setelah berhasil menyimpan untuk mencegah duplikasi saat refresh (PRG pattern)
      header("Location: index.php");
      exit();
    } else {
      $error = "Error: " . $koneksi->error;
    }
  } else {

    $error = "Judul dan Daftar Tugas harus diisi.";
  }
}





// 2. LOGIKA UNTUK MENGUBAH STATUS SELESAI (UPDATE isCompleted)



if (isset($_GET['action']) && $_GET['action'] == 'toggle' && isset($_GET['id'])) {

  $taskId = (int)$_GET['id'];



  $sql_status = "SELECT isCompleted FROM task WHERE id = $taskId";

  $result_status = $koneksi->query($sql_status);



  if ($result_status && $result_status->num_rows > 0) {

    $row = $result_status->fetch_assoc();

    $newStatus = $row['isCompleted'] == 0 ? 1 : 0;



    $sql_update = "UPDATE task SET isCompleted = $newStatus, updatedAt = NOW() WHERE id = $taskId";



    if ($koneksi->query($sql_update) === TRUE) {

      header("Location: index.php");

      exit();
    } else {

      $error_toggle = "Error saat mengubah status: " . $koneksi->error;
    }
  }
}





// 3. LOGIKA UNTUK MENGHAPUS TUGAS (DELETE)



if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {

  $taskId = (int)$_GET['id'];



  // Query DELETE

  $sql_delete = "DELETE FROM task WHERE id = $taskId";



  if ($koneksi->query($sql_delete) === TRUE) {

    // Redirect untuk refresh dan melihat perubahan

    header("Location: index.php");

    exit();
  } else {

    $error_delete = "Error saat menghapus tugas: " . $koneksi->error;
  }
}





// 4. Logika untuk Mengambil Data ToDoList (untuk dropdown)

$sql_lists = "SELECT id, name FROM todolist";

$result_lists = $koneksi->query($sql_lists);



// 5. Logika untuk Mengambil Semua Data Task

$sql_tasks = "SELECT

                t.id, t.title, t.description, t.dueDate, t.isCompleted, t.priority, l.name AS list_name

              FROM

                task t

              JOIN

                todolist l ON t.todolist_id = l.id

              ORDER BY

                t.isCompleted ASC, t.priority ASC, t.dueDate ASC, t.id DESC";

$result_tasks = $koneksi->query($sql_tasks);



?>



<!DOCTYPE html>

<html lang="id">



<head>

  <meta charset="UTF-8">

  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Aplikasi To-Do List (Terkoneksi DB)</title>

  <link rel="stylesheet" href="style.css">

</head>



<body>

  <div class="container">

    <h1>✅ Aplikasi To-Do List Sederhana</h1>



    <?php if (isset($pesan)): ?>

      <div class="message success"><?php echo $pesan; ?></div>

    <?php endif; ?>

    <?php if (isset($error)): ?>

      <div class="message error">Error: <?php echo $error; ?></div>

    <?php endif; ?>

    <?php if (isset($error_toggle)): ?>

      <div class="message error">Error Toggle: <?php echo $error_toggle; ?></div>

    <?php endif; ?>

    <?php if (isset($error_delete)): ?>

      <div class="message error">Error Delete: <?php echo $error_delete; ?></div>

    <?php endif; ?>



    <h2>Tambah Tugas Baru</h2>

    <form action="" method="POST" class="form-tambah">

      <label for="title">Judul Tugas:</label>

      <input type="text" id="title" name="title" required>



      <label for="description">Deskripsi Tugas (Opsional):</label>

      <textarea id="description" name="description" rows="3"></textarea>



      <label for="todolist_id">Masukkan ke Daftar:</label>

      <select id="todolist_id" name="todolist_id" required>

        <option value="">-- Pilih Daftar --</option>

        <?php

        if ($result_lists && $result_lists->num_rows > 0) {

          while ($row = $result_lists->fetch_assoc()) {

            echo "<option value='{$row['id']}'>{$row['name']}</option>";
          }
        } else {

          echo "<option value='' disabled>-- BELUM ADA DAFTAR TUGAS DI TABEL TODOLIST --</option>";
        }

        ?>

      </select>



      <label for="dueDate">Batas Waktu:</label>

      <input type="date" id="dueDate" name="dueDate">



      <label for="priority">Prioritas (1=Tinggi, 3=Rendah):</label>

      <select id="priority" name="priority">

        <option value="1">1 (Tinggi)</option>

        <option value="2" selected>2 (Sedang)</option>

        <option value="3">3 (Rendah)</option>

      </select>



      <button type="submit" name="tambah_task">Simpan Tugas</button>

    </form>



    <h2>Daftar Semua Tugas</h2>

    <table>

      <thead>

        <tr>

          <th>ID</th>

          <th>Judul Tugas</th>

          <th>Daftar</th>

          <th>Batas Waktu</th>

          <th>Prioritas</th>

          <th>Status</th>

          <th>Aksi</th>

        </tr>

      </thead>

      <tbody>

        <?php

        if ($result_tasks && $result_tasks->num_rows > 0) {

          while ($row = $result_tasks->fetch_assoc()) {

            $taskId = $row['id'];

            $isCompleted = $row['isCompleted'];



            $status_class = $isCompleted ? 'completed-row' : '';

            $priority_class = 'priority-' . $row['priority'];

            $status_text = $isCompleted ? 'Selesai' : 'Belum';

            $action_text_toggle = $isCompleted ? 'Tandai Belum' : 'Tandai Selesai';

            $action_class_toggle = $isCompleted ? 'uncomplete-btn' : 'complete-btn';



            echo "<tr class='{$status_class}'>";

            echo "<td>{$taskId}</td>";

            echo "<td>";

            echo "<strong>{$row['title']}</strong>";

            if (!empty($row['description'])) {

              echo "<span class='task-detail'>({$row['description']})</span>";
            }

            echo "</td>";

            echo "<td>{$row['list_name']}</td>";

            echo "<td>{$row['dueDate']}</td>";

            echo "<td class='{$priority_class}'>{$row['priority']}</td>";

            echo "<td>{$status_text}</td>";



            // Kolom Aksi

            echo "<td>";

            // Tombol Toggle (Ubah Status)

            echo "<a href='?action=toggle&id={$taskId}'><button class='action-btn {$action_class_toggle}'>{$action_text_toggle}</button></a>";

            // Tombol Hapus (DELETE)

            echo "<a href='?action=delete&id={$taskId}' onclick=\"return confirm('Anda yakin ingin menghapus tugas \\'{$row['title']}\\'?');\"><button class='action-btn delete-btn'>Hapus</button></a>";

            echo "</td>";

            echo "</tr>";
          }
        } else {

          echo "<tr><td colspan='7' style='text-align:center;'>Belum ada tugas yang tersimpan.</td></tr>";
        }

        ?>

      </tbody>

    </table>

  </div>

</body>

</html>
<?php

$koneksi->close();

?>