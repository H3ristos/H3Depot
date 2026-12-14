<?php
// Accès aux utilisateurs : fichier JSON (data/users.json), aucune extension PHP requise

function load_users()
{
    if (!file_exists(USERS_PATH)) {
        return array();
    }
    $users = json_decode(file_get_contents(USERS_PATH), true);
    if (!is_array($users)) {
        return array();
    }
    return $users;
}

function find_user_by_email($email)
{
    foreach (load_users() as $user) {
        if (strcasecmp($user['email'], $email) === 0) {
            return $user;
        }
    }
    return null;
}

function find_user_by_name($name)
{
    foreach (load_users() as $user) {
        if (strcasecmp($user['name'], $name) === 0) {
            return $user;
        }
    }
    return null;
}

// Lecture + écriture sous verrou pour éviter les inscriptions simultanées qui s'écrasent
function create_user($name, $email, $password_hash)
{
    $handle = fopen(USERS_PATH, 'c+');
    flock($handle, LOCK_EX);

    $users = json_decode(stream_get_contents($handle), true);
    if (!is_array($users)) {
        $users = array();
    }

    $id = 1;
    foreach ($users as $user) {
        if ($user['id'] >= $id) {
            $id = $user['id'] + 1;
        }
    }

    $users[] = array(
        'id'         => $id,
        'name'       => $name,
        'email'      => $email,
        'password'   => $password_hash,
        'created_at' => date('Y-m-d H:i:s')
    );

    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    return $id;
}
