<?php
// tiny phar packer: php -d phar.readonly=0 buildphar.php <sourceFolder> <out.phar>
if($argc < 3){
	fwrite(STDERR, "usage: php buildphar.php <sourceFolder> <out.phar>\n");
	exit(1);
}
$src = rtrim(str_replace("\\", "/", realpath($argv[1])), "/");
$out = $argv[2];
@unlink($out); // 必须删旧包：new Phar 对已存在的文件是“打开并往里加”，旧代码会残留
$phar = new Phar($out);
$phar->startBuffering();
$phar->buildFromDirectory($src);
$phar->setStub("<?php __HALT_COMPILER();");
$phar->stopBuffering();
echo "built $out\n";
