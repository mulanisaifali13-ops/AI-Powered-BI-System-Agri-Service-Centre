<?php
    session_start();
    require '../db.php';
    
    if ($_SERVER["REQUEST_METHOD"] == "POST")
    {
        if(isset($_POST['upload']))
        {
            $pic = $_FILES['profilePic'];
            $picName = $pic['name'];
            $picTmpName = $pic['tmp_name'];
            $picSize = $pic['size'];
            $picError = $pic['error'];
            $picType = $pic['type'];

            $picExt = explode('.', $picName);
            $picActualExt = strtolower(end($picExt));
            $allowed = array('jpg','jpeg','png');

            if(in_array($picActualExt, $allowed))
            {
                if($picError === 0)
                {
                    $_SESSION['picId'] = $_SESSION['id'];
                    $categoryPrefix = (isset($_SESSION['Category']) && $_SESSION['Category'] == 1) ? 'user' : 'admin';
                    $picNameNew = "profile_".$categoryPrefix."_".$_SESSION['picId'].".".$picActualExt ;
                    $_SESSION['picName'] = $picNameNew;
                    $_SESSION['picExt'] = $picActualExt;
                    $picDestination = "../images/profileImages/".$picNameNew;
                    move_uploaded_file($picTmpName, $picDestination);
                    $id = $_SESSION['id'];

                    // Update the appropriate table depending on user category
                    $epicExt = mysqli_real_escape_string($conn, $picActualExt);
                    if (isset($_SESSION['Category']) && $_SESSION['Category'] == 1) {
                        // farmer (User) - Check if picExt column exists
                        $colCheckSql = "SHOW COLUMNS FROM farmer LIKE 'picExt'";
                        $colRes = mysqli_query($conn, $colCheckSql);
                        if (!$colRes || mysqli_num_rows($colRes) == 0) {
                            $alterSql = "ALTER TABLE farmer ADD COLUMN picExt VARCHAR(10)";
                            @mysqli_query($conn, $alterSql);
                        }
                        $sql = "UPDATE farmer SET picExt='$epicExt' WHERE fid='$id'";
                    } else {
                        // buyer (Admin) - Check if picExt column exists
                        $colCheckSql = "SHOW COLUMNS FROM buyer LIKE 'picExt'";
                        $colRes = mysqli_query($conn, $colCheckSql);
                        if (!$colRes || mysqli_num_rows($colRes) == 0) {
                            $alterSql = "ALTER TABLE buyer ADD COLUMN picExt VARCHAR(10)";
                            @mysqli_query($conn, $alterSql);
                        }
                        $sql = "UPDATE buyer SET picExt='$epicExt' WHERE bid='$id'";
                    }

                    $result = mysqli_query($conn, $sql);
                    if($result)
                    {
                        $_SESSION['message'] = "Profile picture Updated successfully !!!";
                        header("Location: ../profileView.php");
                    }
                    else
                    {
                        $_SESSION['message'] = "There was an error in updating your profile picture! Please Try again!";
                        header("Location: ../Login/error.php");
                    }
                }
                else
                {
                    $_SESSION['message'] = "There was an error in uploading your image! Please Try again!";
                    header("Location: ../Login/error.php");
                }
            }
            else
            {
                $_SESSION['message'] = "You cannot upload files with this extension!!!";
                header("Location: ../Login/error.php");
            }
        }
        else if(isset($_POST['remove']) AND $_SESSION['picId'] != 0)
        {
            $picToRemove = "../images/profileImages/".$_SESSION['picName'];
            if(!unlink($picToRemove))
            {
                $_SESSION['message'] = "There was an error in deleting the profile picture!";
                header("Location: ../Login/error.php");
            }
            else
            {
                $_SESSION['message'] = "The profile picture was successfully deleted!";
                $id = $_SESSION['id'];
                // Update DB record to clear picture status
                if (isset($_SESSION['Category']) && $_SESSION['Category'] == 1) {
                    $colCheckSql = "SHOW COLUMNS FROM farmer LIKE 'picExt'";
                    $colRes = mysqli_query($conn, $colCheckSql);
                    if ($colRes && mysqli_num_rows($colRes) > 0) {
                        $sql = "UPDATE farmer SET picExt='png' WHERE fid='$id'";
                        $result = mysqli_query($conn, $sql);
                    }
                } else {
                    $colCheckSql = "SHOW COLUMNS FROM buyer LIKE 'picExt'";
                    $colRes = mysqli_query($conn, $colCheckSql);
                    if ($colRes && mysqli_num_rows($colRes) > 0) {
                        $sql = "UPDATE buyer SET picExt='png' WHERE bid='$id'";
                        $result = mysqli_query($conn, $sql);
                    }
                }
                $_SESSION['picId'] = 0;
                $_SESSION['picExt'] = "png";
                $_SESSION['picName'] = "profile0.png";

                header("Location: ../profileView.php");
            }
        }
        else
        {
            header("Location: ../profileView.php");
        }
    }

function dataFilter($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}


?>
