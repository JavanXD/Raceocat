<h2>Challenge 3: Brute force 2FA code</h2>
<?php
$limit_logins = 5;
$limit_seconds = 5 * 60;
?>
<p>To slow down brute forcing attacks you are only allowed to login <?=(int) $limit_logins?> times per <?= (int) ($limit_seconds / 60) ?> minutes.</p>

<p>
    <a href="?email=raceme@example.org">View login log for <i>raceme@example.org</i></a><br>
    Action: <a href="?email=raceme@example.org&amp;code=0022">Try to login using 0022 as 2FA code</a><br>
    Action: <a href="?email=raceme@example.org&amp;code=0012">Try to login using 0012 as 2FA code</a>
</p>

<?php

if (isset($_REQUEST['email']) && filter_var($_REQUEST['email'], FILTER_VALIDATE_EMAIL)) {

    $email = $_REQUEST['email'];
    if (!demo_is_demo_email($email)) {
        echo '<p>Only @example.org demo addresses are allowed on this instance.</p>';
    } else {

        if (isset($_REQUEST['code'])) {
            demo_reject_cross_site_state_change();
            $code = demo_clamp_positive_int($_REQUEST['code'], 9999);

            $countStmt = $mysqli->prepare('SELECT loginID FROM logins WHERE email = ? AND UNIX_TIMESTAMP(`timestamp`) >= UNIX_TIMESTAMP()-?');
            $countStmt->bind_param('si', $email, $limit_seconds);
            $countStmt->execute();
            $result = $countStmt->get_result();
            $countStmt->close();

            if ($result->num_rows < $limit_logins) {
                $login_success = 0;
                $userStmt = $mysqli->prepare('SELECT userID FROM user WHERE email = ? AND code = ? LIMIT 1');
                $userStmt->bind_param('si', $email, $code);
                $userStmt->execute();
                $userResult = $userStmt->get_result();
                if ($userResult->num_rows === 1) {
                    echo "Login success, 2FA code '" . (int) $code . "' is correct.<br>";
                    $login_success = 1;
                } else {
                    echo 'Wrong code.<br>';
                }
                $userStmt->close();
                race_window(RACE_WINDOW);
                $logStmt = $mysqli->prepare('INSERT INTO logins (email, code, success) VALUES (?, ?, ?)');
                $logStmt->bind_param('sii', $email, $code, $login_success);
                $logStmt->execute();
                $logStmt->close();
            } else {
                echo "Login limit of $limit_logins tries reached, request blocked.<br>";
            }
        }

        $logList = $mysqli->prepare('SELECT email, code, success, timestamp FROM logins WHERE email = ? AND UNIX_TIMESTAMP(timestamp) >= UNIX_TIMESTAMP()-? ORDER BY timestamp DESC LIMIT 20');
        $logList->bind_param('si', $email, $limit_seconds);
        $logList->execute();
        $result = $logList->get_result();
        $logList->close();

        if ($result->num_rows > 0) {
            echo 'List of logins within the last ' . ($limit_seconds / 60) . ' minutes:<br>';
            while ($row = $result->fetch_assoc()) {
                echo '- <i>' . htmlspecialchars($row['email']) . '</i> tried to login at ' . htmlspecialchars((string) $row['timestamp']) . " by using the 2FA code '" . (int) $row['code'] . "' and was " . ($row['success'] ? 'successfull' : 'unsuccessfull') . '<br>';
            }
        } else {
            echo 'No logins in the last ' . ($limit_seconds / 60) . ' minutes.<br>';
        }
    }
}