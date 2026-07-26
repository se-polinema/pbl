{ pkgs ? import <nixpkgs> {} }:
let
  php = pkgs.php84.withExtensions ({ enabled, all }: enabled ++ [
    all.pdo_pgsql
    all.pgsql
    all.mbstring
    all.openssl
    all.curl
    all.tokenizer
    all.xml
    all.ctype
    all.bcmath
    all.fileinfo
    all.gd
    all.intl
    all.zip
    all.pcntl
  ]);
in pkgs.mkShell {
  buildInputs = [ php pkgs.php84Packages.composer ];
}
