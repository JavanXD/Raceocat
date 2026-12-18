<h2>Challenge 2: Multiple poll votes</h2>

<p>You are only allowed to like a postingID once. Similar to a facebook post or a twitter feed.</p>

<p>
    <a href="?postingID=1">View all the likes of postingID 1</a><br>
    Action: <a href="?postingID=1&amp;userID=5">Like postingID 1 with userID 5</a>
</p>
<?php

if (isset($_REQUEST['postingID'])) {

    $postingID = demo_clamp_positive_int($_REQUEST['postingID'], 10_000);

    if (isset($_REQUEST['userID'])) {
        demo_reject_cross_site_state_change();
        $userID = demo_clamp_positive_int($_REQUEST['userID'], 10_000);

        $check = $mysqli->prepare('SELECT postingID, userID FROM likes WHERE userID = ? AND postingID = ?');
        $check->bind_param('ii', $userID, $postingID);
        $check->execute();
        $result = $check->get_result();
        $check->close();

        if ($result->num_rows === 0) {
            echo 'Not liked this post before, add you to the likers.<br>';
            race_window(RACE_WINDOW);
            $insert = $mysqli->prepare('INSERT INTO likes (postingID, userID) VALUES (?, ?)');
            $insert->bind_param('ii', $postingID, $userID);
            if ($insert->execute() && $mysqli->insert_id) {
                echo 'Liked success.<br>';
            } else {
                echo 'error while liking.<br>';
            }
            $insert->close();
        } else {
            echo "Already liked, can't like twice.<br>";
        }
    }

    $list = $mysqli->prepare('SELECT postingID, userID FROM likes WHERE postingID = ?');
    $list->bind_param('i', $postingID);
    $list->execute();
    $result = $list->get_result();
    $list->close();

    echo 'The posting with postingID ' . htmlspecialchars((string) $postingID) . ' was liked by the following people:<br>';
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo '- Liked by userID ' . (int) $row['userID'] . '<br>';
        }
        echo 'Total likes: ' . $result->num_rows . '<br>';
    } else {
        echo '- Noone liked this posting yet, be the first one.<br>';
    }
}