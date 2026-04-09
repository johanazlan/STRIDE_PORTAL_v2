<?php

class User
{
    private $db;

    public function __construct($dbConnection)
    {
        $this->db = $dbConnection;
    }

    public function register($username, $email, $password)
    {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare("INSERT INTO user (username, email, password_hash) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('sss', $username, $email, $hashedPassword);
            return $stmt->execute();
        }
        return false;
    }



    public function changePassword($userId, $oldPassword, $newPassword)
    {
        $stmt = $this->db->prepare("SELECT password_hash FROM user WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if ($user && password_verify($oldPassword, $user['password'])) {
                $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
                $stmt = $this->db->prepare("UPDATE user SET password_hash = ? WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param('si', $hashedPassword, $userId);
                    return $stmt->execute();
                }
            }
        }
        return false;
    }

    // public function forgotPassword($email)
    // {
    //     $token = bin2hex(random_bytes(16));
    //     $stmt = $this->db->prepare("UPDATE users SET reset_token = ? WHERE email = ?");
    //     if ($stmt) {
    //         $stmt->bind_param('ss', $token, $email);
    //         if ($stmt->execute()) {
    //             $resetLink = "https://yourdomain.com/reset_password.php?token=$token";
    //             mail($email, "Password Reset", "Click here to reset your password: $resetLink");
    //             return true;
    //         }
    //     }
    //     return false;
    // }

    public function getUser($user_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM `user` WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param('s', $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if ($user) {
                return $user; // Return the user data
            }
        }

        return false;
    }

    public function updateUser($user_id, $name, $nric, $email)
    {
        $stmtCheck = $this->db->prepare("SELECT id FROM `user` WHERE email = ? AND id != ?");
        if ($stmtCheck) {
            $stmtCheck->bind_param('si', $email, $user_id);
            $stmtCheck->execute();
            $stmtCheck->store_result();

            if ($stmtCheck->num_rows > 0) {
                return "Emel telah digunakan oleh pengguna lain.";
            }
        } else {
            return $this->db->error;
        }

        $stmt = $this->db->prepare("UPDATE `user` SET `name` = ?, `nric` = ?, `email` = ? WHERE id = ?");
        $upper_name = ucwords($name);

        if ($stmt) {
            $stmt->bind_param('sssi', $upper_name, $nric, $email, $user_id);
            $result = $stmt->execute();
            if ($result) {
                return true;
            } else {
                return $stmt->error;
            }
        } else {
            return $this->db->error;
        }
    }
}
