<?php
$demo = getenv('CLINICA_DEMO') === '1';
session_start(['cookie_httponly'=>true,'cookie_secure'=>$demo,'cookie_samesite'=>'Lax','use_strict_mode'=>true]);
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('Cache-Control: no-store');
if (!$demo) {
    if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
    require __DIR__.'/Db.php';
}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$table = ($_GET['vista'] ?? '') === 'especialistas' ? 'especialistas' : 'pacientes';
$patients = $table === 'pacientes';
$extra = $patients ? 'observaciones' : 'especialidad';
$fields = ['nombres'=>'Nombre','apellidos'=>'Apellidos','telefono'=>'Teléfono',$extra=>$patients?'Observaciones':'Especialidad'];
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
if ($demo) {
    $_SESSION['pacientes'] ??= [
        1=>['Alma','Ríos','000 000 0001','Primera consulta'],
        2=>['Bruno','Luna','000 000 0002','Seguimiento'],
        3=>['Clara','Solís','000 000 0003','Cita pendiente']];
    $_SESSION['especialistas'] ??= [
        1=>['Elena','Vega','000 000 0004','Psicología'],
        2=>['Darío','Soto','000 000 0005','Psiquiatría']];
    $rows = &$_SESSION[$table];
} else {
    $rows = [];
    $result = $MySQLiconn->query("SELECT id,nombres,apellidos,telefono,$extra FROM $table ORDER BY id");
    while ($row=$result->fetch_row()) { $key=array_shift($row); $rows[$key]=$row; }
}
$id = (int)($_GET['id'] ?? 0);
if ($id && !isset($rows[$id])) { http_response_code(404); exit('Registro inexistente'); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))) { http_response_code(403); exit; }
    $action=$_POST['accion']??'';
    if ($demo && $action==='reiniciar') {
        unset($_SESSION['pacientes'],$_SESSION['especialistas']);
    } elseif ($id && $action==='eliminar') {
        if ($demo) unset($rows[$id]);
        else {
            $stmt=$MySQLiconn->prepare("DELETE FROM $table WHERE id=?");
            $stmt->bind_param('i',$id);
            $stmt->execute();
        }
    } elseif ($action==='guardar') {
        $values=[];
        foreach (array_keys($fields) as $key) {
            $value=trim((string)($_POST[$key]??''));
            if (strlen($value)>($key==='telefono'?20:($key==='especialidad'?50:100)) || ($value==='' && $key!=='observaciones')) {
                http_response_code(422); exit('Revisa la longitud de los campos.');
            }
            $values[]=$value;
        }
        if ($demo) {
            if (!$id && count($rows)>=30) exit('Límite de la demo. Reinicia los datos.');
            $rows[$id ?: max(array_merge([0],array_keys($rows)))+1]=$values;
        } else {
            $stmt=$MySQLiconn->prepare($id
                ? "UPDATE $table SET nombres=?,apellidos=?,telefono=?,$extra=? WHERE id=?"
                : "INSERT INTO $table (nombres,apellidos,telefono,$extra) VALUES (?,?,?,?)");
            if ($id) $values[]=$id;
            $stmt->bind_param($id?'ssssi':'ssss',...$values);
            $stmt->execute();
        }
    }
    header("Location: /?vista=$table",true,303); exit;
}
?>
<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Gestión clínica</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f7fa;color:#19354b;font:16px/1.45 system-ui}
header{background:#13364a;color:white}nav,main{max-width:1160px;margin:auto;padding:24px}nav,section{display:flex;align-items:center;gap:22px;flex-wrap:wrap}
strong{font-size:21px;margin-right:auto}a{color:#006c6a;text-decoration:none;font-weight:600}nav a{color:#fff}nav .active{color:#88ead8;border-bottom:2px solid}
section{margin:24px 0}h1{margin:0 auto 0 0;font-size:32px}aside{background:#d9f3ee;padding:15px 20px;border-radius:10px;color:#145957}
article,form.editor{background:white;border:1px solid #dbe5ed;border-radius:14px;overflow:auto}
table{border-collapse:collapse;width:100%;text-align:left}td,th{padding:21px 18px;border-bottom:1px solid #edf1f4;overflow-wrap:anywhere;min-width:100px}th{background:#e9f0f5;font-size:14px}
button,.btn,input{font:inherit;border-radius:8px;padding:11px 18px}button,.btn{background:#006e69;border:none;color:white;cursor:pointer;font-weight:600}
.editor{padding:24px;margin-bottom:24px}input{display:block;border:1px solid #b8cbd6;width:100%;margin:5px 0 16px}.delete{background:#a13042}footer{margin-top:24px}footer button{padding:0;background:none;color:#006e69}nav a{font-size:15px}
</style>
<header><nav><strong>Gestión clínica</strong>
<?php foreach (['pacientes','especialistas'] as $view): ?>
<a class="<?= $view===$table?'active':'' ?>" href="?vista=<?= $view ?>"><?= ucfirst($view) ?></a>
<?php endforeach; if (!$demo): ?><a href="logout.php">Salir</a><?php endif ?>
</nav></header><main>
<?php if ($demo): ?><aside>Demostración con datos ficticios. Los cambios solo se ven en tu sesión. Evita ingresar datos reales.</aside><?php endif ?>
<section><h1><?= ucfirst($table) ?></h1><a class="btn" href="?vista=<?= $table ?>&amp;nuevo=1">Agregar <?= $patients?'paciente':'especialista' ?></a></section>
<?php if ($id || isset($_GET['nuevo'])): ?>
<form class="editor" method="post" autocomplete="off">
<input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
<?php foreach (array_keys($fields) as $i=>$key): ?>
<label><?= $fields[$key] ?><input name="<?= $key ?>" value="<?= h($rows[$id][$i]??'') ?>" maxlength="<?= $key==='telefono'?20:($key==='especialidad'?50:100) ?>" <?= $key==='observaciones'?'':'required' ?>></label>
<?php endforeach ?>
<section><button name="accion" value="guardar">Guardar</button><a href="?vista=<?= $table ?>">Cancelar</a>
<?php if ($id): ?><button class="delete" formnovalidate name="accion" value="eliminar">Eliminar</button><?php endif ?></section></form>
<?php endif ?>
<article><table><thead><tr><?php foreach ($fields as $label): ?><th><?= $label ?></th><?php endforeach ?><th>Acciones</th></tr></thead><tbody>
<?php foreach ($rows as $key=>$entry): ?><tr><?php foreach ($entry as $value): ?><td><?= h($value) ?></td><?php endforeach ?><td><a href="?vista=<?= $table ?>&amp;id=<?= $key ?>">Editar</a></td></tr><?php endforeach ?>
</tbody></table></article>
<?php if ($demo): ?><footer><form method="post"><input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>"><button name="accion" value="reiniciar">Restablecer datos de ejemplo</button></form></footer><?php endif ?>
</main></html>
