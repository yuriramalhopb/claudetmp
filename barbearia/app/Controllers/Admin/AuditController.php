<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DB;

final class AuditController extends AdminController
{
    public function index(): string
    {
        $q = $this->req->str('q');
        $sql = 'SELECT l.*, u.name AS uname FROM audit_log l LEFT JOIN users u ON u.id = l.user_id';
        $params = [];
        if ($q !== '') {
            $sql .= ' WHERE l.action LIKE ? OR l.details LIKE ? OR u.name LIKE ?';
            $params = ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%'];
        }
        return $this->view('admin/audit', [
            'title' => 'Auditoria', 'nav' => 'auditoria', 'q' => $q,
            'rows' => DB::all($sql . ' ORDER BY l.id DESC LIMIT 300', $params),
        ]);
    }
}
