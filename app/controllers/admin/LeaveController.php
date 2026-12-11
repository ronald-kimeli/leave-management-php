<?php

namespace app\controllers\admin;

use app\Auth\Auth;
use app\Responses\View;
use app\models\AppliedLeave;
use app\models\User;
use app\Services\LeaveDocument;
use app\controllers\Controller;

class LeaveController extends Controller
{

    public function index()
    {
        $headerTitle = 'Applied Leaves';
        $message = isset($_SESSION['message']) ? $_SESSION['message'] : null;
        $messageCode = isset($_SESSION['message_code']) ? $_SESSION['message_code'] : null;

        return View::render('admin.appliedleaves.index', null, $headerTitle, $message, $messageCode, 200);
    }

    public function appliedLeaves()
    {
        try {
            $itemsPerPage = isset($_GET['perPage']) ? (int) $_GET['perPage'] : 10;
            $search = $_GET['search'] ?? '';
            $query = ($search === '' ? AppliedLeave::model() : AppliedLeave::model()->whereLike(['description' => $search]))->paginate($itemsPerPage);

            $query['data'] = array_map(function ($leave) {

                // $data = $leave->getAttributes();
                $data = [
                    'id' => $leave->getAttributes()['id'],
                    'description' => $leave->getAttributes()['description'],
                    'status' => $leave->getAttributes()['status'],
                ];

                if (method_exists($leave, 'leavetype')) {
                    $leavetype = $leave->leavetype()->getAttributes();
                    $data['leavetype'] = [
                        'name' => $leavetype['name'],
                    ];
                    // $leavetype;
                }

                if (method_exists($leave, 'applied_by')) {
                    $appliedBy = $leave->applied_by()->getAttributes();
                    $data['applied_by'] = [
                        'first_name' => $appliedBy['first_name'],
                        'last_name' => $appliedBy['last_name'],
                    ];
                    // $appliedBy;
                }

                return $data;
            }, $query['data']);

            header('Content-Type: application/json');
            echo json_encode($query, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $e) {
            header('Content-Type: application/json', true, 500);
            echo json_encode(['error' => 'PDOException: ' . $e->getMessage()]);
        } finally {
            exit;
        }
    }

    public function updateAppliedleaveForm($id)
    {
        $leave = $this->findOrRedirect($id);
        $this->seen($leave);
        $warning = $leave->status === 'pending' && $leave->hasEnded() ? 'The selected dates have passed and cannot be updated.' : '';

        return View::render('admin.appliedleaves.edit', [
            'appliedleave' => $leave,
            'total_days' => $leave->totalDays(),
            'warning' => $warning,
        ], 'Edit appliedLeave', $_SESSION['message'] ?? null, $_SESSION['message_code'] ?? null, 200);
    }

    public function show($id)
    {
        $leave = $this->findOrRedirect($id);
        $this->seen($leave);

        return View::render('admin.appliedleaves.show', [
            'appliedleave' => $leave,
            'total_days' => $leave->totalDays(),
            'expired' => $leave->hasEnded(),
            'remaining_days' => $leave->daysLeft(),
        ], 'Show appliedLeave', $_SESSION['message'] ?? null, $_SESSION['message_code'] ?? null, 200);
    }

    /** Opening a pending request takes it off the bell; a decided one is for the employee to see. */
    private function seen(AppliedLeave $leave): void
    {
        if ($leave->status === 'pending' && $leave->seen_at === null) {
            $leave->update(['seen_at' => date('Y-m-d H:i:s')]);
        }
    }

    private function findOrRedirect($id): AppliedLeave
    {
        return AppliedLeave::model()->where(['id' => $id])->get()[0]
            ?? View::redirect('/admin/appliedleaves', 'appliedLeave not found', 'warning', 302);
    }

    public function updateAppliedleave($id, $data)
    {
        if (isset($data['status']) && isset($id)) {
            $leave = AppliedLeave::model()->find($id);

            if ($leave) {
                $accepted = $data['status'] === 'accepted';
                if (!$accepted || !$leave->approved_by) {
                    $leave->approved_by = $accepted ? User::model()->where(['email' => Auth::email()])->get('id')[0]->id : null;
                    $leave->approved_at = $accepted ? date('Y-m-d H:i:s') : null;
                }
                if ($leave->status !== $data['status']) {
                    $leave->seen_at = null;
                }
                $leave->status = $data['status'];
                $leave->from_date = $data['from_date'];
                $leave->to_date = $data['to_date'];
                $updateSuccessful = $leave->update();
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {

                    if ($updateSuccessful) {
                        echo json_encode(['status' => 'success', 'message' => 'Applied Leave updated successfully', 'redirect' => '/admin/appliedleaves']);
                        exit;
                    } else {
                        echo json_encode(['status' => 'danger', 'message' => 'Error occurred while updating Applied Leave', 'redirect' => false]);
                        exit;
                    }
                } else {
                    if ($updateSuccessful) {
                        View::redirect("/admin/appliedleaves", "Applied Leave updated successfully!", "success", 302);
                    } else {
                        View::redirect("/admin/appliedleaves", "Error occurred while updating Applied Leave", "danger", 302);
                    }
                }
            } else {
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    echo json_encode(['status' => 'danger', 'message' => 'Applied Leave Not Found!', 'redirect' => false]);
                    exit;
                } else {
                    View::redirect("/admin/appliedleaves", "Applied Leave Not Found!", "danger", 302);
                }
            }
        }
    }

    public function printLeave($id)
    {
        $doc = LeaveDocument::for((int) $id)
            ?? View::redirect('/admin/appliedleaves', 'Only approved leaves have a document', 'warning', 302);

        return View::render('admin.appliedleaves.certificate', ['doc' => $doc, 'backUrl' => "/admin/appliedleave/show/$id"], $doc['title'] . ' ' . $doc['ref']);
    }
}
