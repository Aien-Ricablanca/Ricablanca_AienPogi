<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

class UsersController extends Controller {
    public function __construct() {
        parent::__construct();
        $this->call->model('UsersModel');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Redirect if not logged in
        if (!isset($_SESSION['user'])) {
            redirect('/auth/login');
            exit;
        }
    }

    public function index() {
        $logged_in_user = $_SESSION['user'];
        $data['logged_in_user'] = $logged_in_user;

        // Pagination setup
        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $q = isset($_GET['q']) ? trim($this->io->get('q')) : '';
        $records_per_page = 10;

        $users = $this->UsersModel->page($q, $records_per_page, $page);
        $data['user'] = $users['records'];
        $total_rows = $users['total_rows'];

        $this->pagination->set_options([
            'first_link'     => '⏮ First',
            'last_link'      => 'Last ⏭',
            'next_link'      => 'Next →',
            'prev_link'      => '← Prev',
            'page_delimiter' => '&page='
        ]);
        $this->pagination->set_theme('custom');
        $this->pagination->initialize($total_rows, $records_per_page, $page, 'users?q='.$q);
        $data['page'] = $this->pagination->paginate();

        $this->call->view('users/index', $data);
    }

    public function create() {
        $logged_in_user = $_SESSION['user'];

        // 🛑 Only admin can create users
        if ($logged_in_user['role'] !== 'admin') {
            show_error('Access denied. Only admin can create users.', 403);
            return;
        }

        if ($this->io->method() === 'post') {
            $data = [
                'username' => $this->io->post('username'),
                'email'    => $this->io->post('email'),
                'role'     => $this->io->post('role'),
                'password' => password_hash($this->io->post('password'), PASSWORD_BCRYPT),
                'created_at' => date('Y-m-d H:i:s')
            ];

            if ($this->UsersModel->insert($data)) {
                redirect('/users');
            } else {
                echo 'Failed to create user.';
            }
        } else {
            $this->call->view('users/create');
        }
    }

    public function update($id) {
        $logged_in_user = $_SESSION['user'];
        $user = $this->UsersModel->get_user_by_id($id);

        if (!$user) {
            echo "User not found.";
            return;
        }

        // 🛑 Regular users can only update *their own* account
        if ($logged_in_user['role'] !== 'admin' && $logged_in_user['id'] != $id) {
            show_error('Access denied. You can only edit your own account.', 403);
            return;
        }

        if ($this->io->method() === 'post') {
            $username = $this->io->post('username');
            $email = $this->io->post('email');

            if ($logged_in_user['role'] === 'admin') {
                $role = $this->io->post('role');
                $password = $this->io->post('password');
                $data = [
                    'username' => $username,
                    'email' => $email,
                    'role' => $role
                ];
                if (!empty($password)) {
                    $data['password'] = password_hash($password, PASSWORD_BCRYPT);
                }
            } else {
                // Normal users can’t change role or password
                $data = [
                    'username' => $username,
                    'email' => $email
                ];
            }

            if ($this->UsersModel->update($id, $data)) {
                redirect('/users');
            } else {
                echo 'Failed to update user.';
            }
        } else {
            $data['user'] = $user;
            $data['logged_in_user'] = $logged_in_user;
            $this->call->view('users/update', $data);
        }
    }

    public function delete($id) {
        $logged_in_user = $_SESSION['user'];

        // 🛑 Only admin can delete users
        if ($logged_in_user['role'] !== 'admin') {
            show_error('Access denied. Only admin can delete users.', 403);
            return;
        }

        if ($this->UsersModel->delete($id)) {
            redirect('/users');
        } else {
            echo 'Failed to delete user.';
        }
    }

    public function logout() {
        session_destroy();
        redirect('/auth/login');
    }
}
