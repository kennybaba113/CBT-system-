<?php
session_start();
include '../includes/connect.php';
include '../includes/page_history.php';

if (!isset($_SESSION['lecturer_id'])) {
    die("Access denied.");
}

if (!isset($_GET['test_id'])) {
    die("No test selected.");
}

$test_id = intval($_GET['test_id']);
$msg = "";

// ---------------------------
// Utility Functions
// ---------------------------
function getNextQuestionNumber($conn, $test_id) {
    $res = $conn->query("SELECT MAX(question_number) AS max_no FROM questions WHERE test_id=$test_id");
    $row = $res->fetch_assoc();
    return ($row['max_no'] ?? 0) + 1;
}

function uploadDiagram($file) {
    if (!empty($file['name'])) {
        $upload_dir = "../uploads/questions/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $filename = time() . '_' . basename($file['name']);
        $target_file = $upload_dir . $filename;

        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            return $filename; // Return only filename
        }
    }
    return null;
}

// ---------------------------
// Handle Manual Question
// ---------------------------
if (isset($_POST['add_question'])) {
    $question_type = $_POST['question_type'];
    $question_text = trim($_POST['question_text']);
    $marks = intval($_POST['marks']);

    $option_a = $option_b = $option_c = $option_d = null;
    $correct_answers = '';

    if ($question_type === 'Objective' || $question_type === 'Diagram') {
        $option_a = trim($_POST['option_a'] ?? '');
        $option_b = trim($_POST['option_b'] ?? '');
        $option_c = trim($_POST['option_c'] ?? '');
        $option_d = trim($_POST['option_d'] ?? '');
        $correct_answers = isset($_POST['correct']) ? implode(',', $_POST['correct']) : '';
    } elseif ($question_type === 'JAMA') {
        $correct_answers = trim($_POST['jama_answer'] ?? '');
    }

    $image_paths = [];
    if (!empty($_FILES['diagram']['name'])) {
        $uploaded_file = uploadDiagram($_FILES['diagram']);
        if ($uploaded_file) $image_paths[] = $uploaded_file;
    }

    $image_paths_json = json_encode($image_paths);
    $qno = getNextQuestionNumber($conn, $test_id);

    $stmt = $conn->prepare("INSERT INTO questions 
        (test_id, question_number, question_text, question_type, option_a, option_b, option_c, option_d, correct_answers, marks, image_path) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssssssis", $test_id, $qno, $question_text, $question_type, $option_a, $option_b, $option_c, $option_d, $correct_answers, $marks, $image_paths_json);
    if ($stmt->execute()) {
        $msg = "✅ Question {$qno} added successfully!";
    } else {
        $msg = "❌ Error: " . $stmt->error;
    }
    $stmt->close();
}

// ---------------------------
// Handle Bulk CSV Upload
// ---------------------------
if (isset($_POST['upload_csv'])) {

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== 0) {
        $msg = "CSV file upload failed.";
    } else {

        $file = fopen($_FILES['csv_file']['tmp_name'], 'r');
        fgetcsv($file); // skip header row

        $qno = getNextQuestionNumber($conn, $test_id);
        $inserted = 0;

        /* ==========================================
           STEP 1: Upload ALL diagram files once
        ========================================== */

        $uploadedImages = [];

        if (isset($_FILES['diagram_files']) && !empty($_FILES['diagram_files']['name'][0])) {

            foreach ($_FILES['diagram_files']['name'] as $idx => $name) {

                if (!empty($name)) {

                    $uploaded_file = uploadDiagram([
                        'name'     => $_FILES['diagram_files']['name'][$idx],
                        'tmp_name' => $_FILES['diagram_files']['tmp_name'][$idx]
                    ]);

                    if ($uploaded_file) {
                        // Map original filename to saved filename
                        $uploadedImages[$name] = $uploaded_file;
                    }
                }
            }
        }

        /* ==========================================
           STEP 2: Read CSV and Insert Questions
        ========================================== */

        while (($row = fgetcsv($file)) !== false) {

            $row = array_map('trim', $row);

            if (count($row) < 8) continue; // skip invalid rows

            [
                $q_type,
                $q_text,
                $opt_a,
                $opt_b,
                $opt_c,
                $opt_d,
                $correct,
                $marks,
                $diagram_files_str
            ] = array_pad($row, 9, null);

            if (empty($q_text)) continue;

            /* ---------- Handle Diagrams ---------- */

            $image_paths = [];

            if (!empty($diagram_files_str)) {

                $diagram_files = explode(';', $diagram_files_str);

                foreach ($diagram_files as $diagram_file) {

                    $diagram_file = trim($diagram_file);

                    if (isset($uploadedImages[$diagram_file])) {
                        $image_paths[] = $uploadedImages[$diagram_file];
                    }
                }
            }

            $image_paths_json = json_encode($image_paths);

            /* ---------- Handle Options ---------- */

            $option_a = $option_b = $option_c = $option_d = null;
            $correct_answers = '';

            if ($q_type === 'Objective' || $q_type === 'Diagram') {
                $option_a = $opt_a;
                $option_b = $opt_b;
                $option_c = $opt_c;
                $option_d = $opt_d;
                $correct_answers = $correct;
            } elseif ($q_type === 'JAMA') {
                $correct_answers = $correct;
            }

            /* ---------- Insert Question ---------- */

            $stmt = $conn->prepare("
                INSERT INTO questions 
                (test_id, question_number, question_text, question_type, 
                 option_a, option_b, option_c, option_d, 
                 correct_answers, marks, image_path) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "issssssssis",
                $test_id,
                $qno,
                $q_text,
                $q_type,
                $option_a,
                $option_b,
                $option_c,
                $option_d,
                $correct_answers,
                $marks,
                $image_paths_json
            );

            if ($stmt->execute()) {
                $inserted++;
                $qno++;
            }

            $stmt->close();
        }

        fclose($file);

        $msg = "✅ $inserted questions uploaded successfully!";
    }
}

// ---------------------------
// Fetch Questions
// ---------------------------
$testStmt = $conn->prepare("SELECT * FROM tests WHERE id = ?");
$testStmt->bind_param("i", $test_id);
$testStmt->execute();
$test = $testStmt->get_result()->fetch_assoc();

if (!$test) {
    die("Test not found.");
}

$test_status = strtolower(trim($test['status']));
$can_edit = ($test_status == 'draft');


$questions = $conn->query("SELECT * FROM questions WHERE test_id=$test_id ORDER BY question_number");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Upload Questions - <?= htmlspecialchars($test['course_code']); ?></title>
<link href="../assets/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://polyfill.io/v3/polyfill.min.js?features=es6"></script>
<script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
<style>
body {font-family:'Poppins',sans-serif; background:#111; color:#fff; margin:0;}
.container {max-width:900px;margin:50px auto;position:relative; z-index:1;}
.card {background: rgba(255,255,255,0.1); padding:20px; border-radius:15px; margin-bottom:20px; color:#fff;}
.form-control {border-radius:10px; background: rgba(255,255,255,0.1); color:#000; border:none; padding:10px;}
.btn-success {background: linear-gradient(135deg,#00c853,#007e33); font-weight:bold;}
.btn-success:hover {transform:scale(1.05); background: linear-gradient(135deg,#007e33,#00c853);}
.table td, .table th {color:#fff;}
.img-preview {max-width:150px; margin-top:5px;}
</style>
</head>
<body>
<div class="container">

<h3>Test: <?= htmlspecialchars($test['course_code']); ?></h3>

<?php if($msg): ?><div class="alert alert-info"><?= $msg ?></div><?php endif; ?>

<!-- MANUAL QUESTION -->
<div class="card">
<h4>Add Manual Question</h4>
<form method="POST" enctype="multipart/form-data">
<label>Type</label>
<select name="question_type" id="question_type" class="form-control">
<option value="Objective">Objective</option>
<option value="Diagram">Diagram</option>
<option value="JAMA">JAMA</option>
</select>

<label>Question Text</label>
<textarea name="question_text" class="form-control" required></textarea>

<div id="options_fields">
<label>Options</label>
<div class="row">
<div class="col-md-6"><input type="text" name="option_a" placeholder="Option A" class="form-control"></div>
<div class="col-md-6"><input type="text" name="option_b" placeholder="Option B" class="form-control"></div>
<div class="col-md-6"><input type="text" name="option_c" placeholder="Option C" class="form-control"></div>
<div class="col-md-6"><input type="text" name="option_d" placeholder="Option D" class="form-control"></div>
</div>
<label>Correct Answers</label>
<div><input type="checkbox" name="correct[]" value="A"> A 
<input type="checkbox" name="correct[]" value="B"> B 
<input type="checkbox" name="correct[]" value="C"> C 
<input type="checkbox" name="correct[]" value="D"> D </div>
</div>

<div id="jama_answer_div" style="display:none;">
<label>JAMA Answer</label>
<input type="text" name="jama_answer" class="form-control">
</div>

<label>Marks</label>
<input type="number" name="marks" class="form-control" min="1" value="1">

<label>Diagram (optional)</label>
<input type="file" name="diagram" class="form-control" accept="image/*">

<button type="submit" name="add_question" class="btn btn-success mt-2 w-100">Add Question</button>
</form>
</div>

<!-- BULK UPLOAD -->
<div class="card">
<h4>Bulk Upload Questions</h4>
<form id="bulkForm" method="POST" enctype="multipart/form-data">
<label>CSV File</label>
<input type="file" name="csv_file" accept=".csv" required class="form-control">

<label>Diagram Images (optional, multiple)</label>
<input type="file" id="diagramFiles" name="diagram_files[]" multiple accept="image/*" class="form-control">


<div id="fileList"></div>

<button type="submit" name="upload_csv" class="btn btn-success mt-2 w-100">Upload CSV</button>
</form>
</div>

<!-- QUESTIONS LIST -->
<div class="card">
<h4>Questions Added</h4>
<?php if($questions->num_rows): ?>
<table class="table table-dark table-striped">
<thead><tr>
<th>#</th><th>Type</th><th>Question</th><th>Options / Answer</th><th>Marks</th><th>Actions</th>
</tr></thead>
<tbody>
<?php while($q = $questions->fetch_assoc()): ?>
<tr>
<td><?= $q['question_number'] ?></td>
<td><?= $q['question_type'] ?></td>
<td><?= htmlspecialchars($q['question_text']) ?>
<?php if($q['image_path']): 
$images = json_decode($q['image_path'], true);
foreach($images as $img): ?>
<img src="../uploads/questions/<?= $img ?>" class="img-preview">
<?php endforeach; endif; ?>
</td>
<td>
<?php if($q['question_type']==='JAMA'){ echo htmlspecialchars($q['correct_answers']); } 
else { 
$opts = ['A'=>$q['option_a'],'B'=>$q['option_b'],'C'=>$q['option_c'],'D'=>$q['option_d']];
foreach($opts as $key=>$val){ 
if($val) echo "$key: $val ".(strpos($q['correct_answers'],$key)!==false?'✅':'')."<br>"; 
} } ?>
</td>
<td><?= $q['marks'] ?></td>
<td>
<a href="edith_question.php?id=<?= $q['id'] ?>&test_id=<?= $test_id ?>" class="btn btn-warning btn-sm">Edit</a>
<a href="delete_question.php?id=<?= $q['id'] ?>&test_id=<?= $test_id ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">Delete</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?>
<p>No questions added yet.</p>
<?php endif; ?>
<a href="manage_tests.php" class="btn btn-primary w-100 mt-2">Finish & Go to Dashboard</a>
</div>

</div>

<script>
// Show/hide options or JAMA
$('#question_type').change(function(){
    if(this.value==='JAMA'){ $('#options_fields').hide(); $('#jama_answer_div').show(); }
    else { $('#options_fields').show(); $('#jama_answer_div').hide(); }
});

// Handle multiple diagram preview for bulk
let selectedFiles = [];
const diagramInput = document.getElementById('diagramFiles');
const fileListDiv = document.getElementById('fileList');

diagramInput.addEventListener('change', function(e){
    for(let i=0;i<e.target.files.length;i++){
        selectedFiles.push(e.target.files[i]);
    }
    renderFiles();
});


function renderFiles(){
    fileListDiv.innerHTML='';
    selectedFiles.forEach((f,i)=>{
        const p=document.createElement('p');
        p.textContent=f.name+' ';
        const btn=document.createElement('button');
        btn.type='button'; btn.textContent='❌';
        btn.onclick=()=>{ selectedFiles.splice(i,1); renderFiles(); };
        p.appendChild(btn);
        fileListDiv.appendChild(p);
    });
}

</script>
</body>
</html>
