<?php
  $versions = shell_exec("git tag | sort --version-sort --reverse");
  $versions = array_filter(explode("\n", $versions));
?>
<!DOCTYPE html>
<html>
  <head>
        <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wolfgang Documentation</title>
    <link rel="stylesheet" href="doc.css"/>
  </head>
  <body>
    <div class="main-page">
      <div class="page-header">
        <h1>Wolfgang Documentation</h1>
      </div>
      <div class="content">
        <ul id="versions">
            <?php foreach ($versions as $version) { ?>
              <li><a href="./v/<?php echo str_replace("v", "", $version);?>/phpdoc/index.html"><?php echo $version;?></a></li>
            <?php } ?>
        </ul>
      </div>
    </div>
  </body>
</html>

 