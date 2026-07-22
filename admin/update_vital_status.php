<?php

include "../database/connection.php";

if(isset($_GET['id']) && isset($_GET['status'])){

    $id = $_GET['id'];

    $status = $_GET['status'];

    $sql = "UPDATE vital_events 
            SET status='$status'
            WHERE id='$id'";

    if($conn->query($sql)){

        header("Location: vital_events.php");

    }else{

        echo "Update Failed";

    }

}

?>
