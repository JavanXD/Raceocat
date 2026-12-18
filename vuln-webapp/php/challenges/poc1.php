<h2>Challenge 1: Bank account withdraw</h2>

<p>You can withdraw only enough money so that your bank account is not in the negative. Your bank account can not overspend.</p>

<p>
    <a href="?accountID=1">View bank account balance of accountID 1</a><br>
    <a href="?accountID=2">View bank account balance of accountID 2</a><br>
    Action: <a href="?accountID=1&amp;amount=500">Withdraw 500&euro; from accountID 1</a>
</p>
<?php

if (isset($_REQUEST['accountID'])) {

    $accountID = demo_clamp_positive_int($_REQUEST['accountID'], 10_000);
    $balance = null;

    $stmt = $mysqli->prepare('SELECT balance FROM bank WHERE accountID = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $accountID);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $balance = (int) $row['balance'];
            echo 'Current balance: ' . $balance . " &euro;<br>";
        }
        $stmt->close();
    }

    if (isset($_REQUEST['amount'])) {
        demo_reject_cross_site_state_change();
        $amount = demo_clamp_positive_int($_REQUEST['amount'], 1_000_000);
        echo 'You are withdrawing: ' . $amount . " &euro; <br>";
        if ($balance === null) {
            echo 'AccountID ' . htmlspecialchars((string) $accountID) . ' not found.<br>';
        } else {
            $new_balance = $balance - $amount;
            race_window(RACE_WINDOW);
            if ($new_balance >= 0) {
                $update = $mysqli->prepare('UPDATE bank SET balance = balance - ? WHERE accountID = ?');
                if ($update) {
                    $update->bind_param('ii', $amount, $accountID);
                    $update->execute();
                    if ($update->affected_rows === 1) {
                        echo 'Withdrawed ' . $amount . ' &euro;, the new balance is ' . $new_balance . " &euro;.<br>";
                    } else {
                        echo 'AccountID ' . htmlspecialchars((string) $accountID) . ' not found.<br>';
                    }
                    $update->close();
                }
            } else {
                echo "You don't have enought money in your bank account (currently: $balance &euro;) to withdrawal $amount &euro;.<br>";
            }
        }
    }
}