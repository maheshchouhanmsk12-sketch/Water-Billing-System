<?php include("header.php"); ?>
<?php
$dbReady = ($conn instanceof mysqli) && wbs_table_exists($conn, 'user');
$dbStatusError = (!$conn && isset($db)) ? $db->getLastError() : '';
?>
  <body style="background:url(img/warer-flow-pipe4.gif); background-size:cover;">

    <div class="container">
        <div id="loginbox" style="margin-top:140px; max-width:450px;" class="mainbox col-md-6 col-md-offset-3 col-sm-8 col-sm-offset-2">
            <div class="panel panel-info" style="background:url(img/warer-flow-pipe3.gif); background-size:cover;">
                    <div class="panel-heading">
                        <div class="panel-title">Water Billing System - Sign In</div>
                    </div>

                    <div style="padding-top:30px; background: rgba(255,255,255,0.88);" class="panel-body">

                        <?php if (!$dbReady): ?>
                        <div class="alert alert-warning" role="alert">
                            <strong>Database Setup Required:</strong>
                            <?php if ($dbStatusError !== ''): ?>
                                <span>Database connection issue: <?php echo htmlspecialchars($dbStatusError, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php else: ?>
                                <span>Tables not found in database.</span>
                            <?php endif; ?>
                            <div style="margin-top:8px;">
                                <a href="db_setup.php" class="btn btn-primary btn-sm">Open 1-Click DB Importer (db_setup.php)</a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['err'])): ?>
                        <div id="login-alert" class="alert alert-danger col-sm-12">
                            Invalid username or password. Please try again.
                        </div>
                        <?php else: ?>
                        <div style="display:none;" id="login-alert" class="alert alert-danger col-sm-12"></div>
                        <?php endif; ?>

                        <form action="process.php" method="post">

                            <div style="margin-bottom: 25px" class="input-group">
                                <span class="input-group-addon"><i class="glyphicon glyphicon-user"></i></span>
                                <input id="login-username" type="text" class="form-control" style="background-color:transparent; color:#000; font-family:Arial, Helvetica, sans-serif; font-size:16px; font-weight:bolder;" name="username" value="" placeholder="username" required>
                            </div>

                            <div style="margin-bottom: 25px" class="input-group">
                                <span class="input-group-addon"><i class="glyphicon glyphicon-lock"></i></span>
                                <input id="login-password" type="password" class="form-control" name="password" placeholder="password" style="background-color:transparent; color:#000; font-family:Arial, Helvetica, sans-serif; font-size:16px; font-weight:bolder;" required>
                            </div>

                            <div style="margin-top:10px" class="form-group">
                                <div class="col-sm-12 controls">
                                    <a href="db_setup.php" class="btn btn-default btn-sm">DB Setup</a>
                                    <button type="submit" class="btn btn-success pull-right"><span class="glyphicon glyphicon-check"></span> Login</button>
                                </div>
                            </div>
                        </form>
                    </div>
            </div>
        </div>
    </div>

<?php
if (isset($_GET['err'])) {
    echo '<embed src="Ding-dong-intercom.mp3" autostart="false" loop="false" />';
}
?>
  </body>
</html>
