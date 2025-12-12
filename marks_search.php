<?php
require '../db.php';
$search_results = [];
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $regulation_id = $_POST['regulation_id'];
    $semester_id = $_POST['semester_id'];
    $regno = $_POST['regno'];

    $stmt = $conn->prepare("
        SELECT im.regno, s.name, im.course_code, c.course_name, im.marks, im.theory, im.integrated, im.elective, im.lab, im.created_at
        FROM internal_marks im 
        LEFT JOIN students s ON im.regno = s.regno
        LEFT JOIN course c ON im.course_id = c.id

        WHERE im.regulation_id = ? AND im.semester_id = ? AND im.regno = ? 
    ");
    $stmt->bind_param("iis", $regulation_id, $semester_id, $regno);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $search_results[] = $row;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Search Internal Marks</title>
   <style>
    body { font-family: Arial, sans-serif; background: #f4f6f9; }

    input[type="text"], select {
        /* width: 10%; */
        padding: 10px 12px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 14px;
        transition: border-color 0.3s ease;
    }

    .content {
        flex: 1;
        padding: 40px;
        background: #f8f9fa;
    }

    h2 { text-align: center; }

    .filter-bar {
        display: flex;
        justify-content: space-evenly;
        align-items: flex-start;
        flex-wrap: wrap;
        margin: 10px 0;
    }

    .filter-bar form {
        display: flex;
        align-items: center;
        gap: 30px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
    }

    th, td {
        border: 1px solid #ccc;
        padding: 10px;
        text-align: center;
    }

    th {
        background: #3498db;
        color: white;
    }

    .checkbox-group label {
        font-weight: bold;
        margin-bottom: 10px;
    }
    .checkbox-group {
        margin-top: 15px;
    }


    label {
        font-weight: bold;
        margin-top: 10px; 
        display: inline-block;
    }

    input[type="text"] {
        width: 10%;
        padding: 8px;
        margin-top: 5px;
        border-radius: 5px;
        border: 1px solid #ccc;
    }

    .btn {
        margin-top: 15px;
        background: #007BFF;
        color: white;
        border: none;
        padding: 10px 15px;
        border-radius: 5px;
        cursor: pointer;
    }

    .btn:hover { background: #0056b3; }
</style>

</head>
<body>

 <div class="content">
    <h2>Search Internal Marks</h2>
    <form method="POST">
        <div class="filter-bar">
        <label>Regulation:</label>
        <select name="regulation_id" required>
            <option value="">Select Regulation</option>
            <option value="R2021">R2021</option>
            <option value="R2022">R2022</option>
        </select><br><br><br>

        <label>Semester:</label>
        <select name="semester_id" required>
            <option value="">Select Semester</option>
            <?php
            $semResult = $conn->query("SELECT id, semesters FROM semesters");
            while ($row = $semResult->fetch_assoc()):
            ?>
                <option value="<?= $row['id'] ?>"> <?= $row['semesters'] ?> </option>
            <?php endwhile; ?>
        </select><br><br>
        <label>Reg No</label>
        <input type="text" name="regno" required>
        <button type="submit" class="btn">Search</button>
    </form>
    </div>
 </div>

    <?php if (!empty($search_results)): ?>
        <table>
            <tr>
                <th>Regno</th>
                <th>Name</th>
                <th>Course Code</th>
                <th>Course Name</th>
                <th>Marks</th>
                <th>Theory</th>
                <th>Integrated</th>
                <th>Elective</th>
                <th>Lab</th>
                <th>Date</th>
            </tr>
            <?php foreach ($search_results as $row): ?>
                <tr>
                    <td><?= $row['regno'] ?></td>
                    <td><?= $row['name'] ?></td>
                    <td><?= htmlspecialchars($row['course_code']) ?></td>
                    <td><?= htmlspecialchars($row['course_name']) ?></td>
                    <td><?= htmlspecialchars($row['marks']) ?></td>
                    <td><?= $row['theory'] ? '✔ ' : '-' ?></td>
                    <td><?= $row['integrated'] ? '✔ ' : '-' ?></td>
                    <td><?= $row['elective'] ? '✔ ' : '-' ?></td>
                    <td><?= $row['lab'] ? '✔ ' : '-' ?></td>
                    <td><?= $row['created_at'] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php elseif ($_SERVER["REQUEST_METHOD"] == "POST"): ?>
        <p>No records found for the given criteria.</p>
    <?php endif; ?>
</div>
</body>
</html>
