let
  lock = builtins.fromJSON (builtins.readFile ./flake.lock);
  nixpkgsLock = lock.nodes.nixpkgs.locked;
  pinnedPkgs = import (builtins.fetchTarball {
    url = "https://github.com/NixOS/nixpkgs/archive/${nixpkgsLock.rev}.tar.gz";
    sha256 = nixpkgsLock.narHash;
  }) { };
in
{ pkgs ? pinnedPkgs }:

let
  # Samakan dengan bun-version di .github/workflows/ci.yml dan image Bun di Dockerfile.
  bunVersion = "1.4.5";
  sources = {
    x86_64-linux = { asset = "linux-x64"; hash = "sha256-lFWbO1KJlaSUUvnyQEzsdPLv19BuCgAKjNIUsCw2Zus="; };
    aarch64-linux = { asset = "linux-aarch64"; hash = "sha256-GGVqO/DqVkH1eWrkITt1JVV5pwoP3tLzN5M3hVaM34Q="; };
    aarch64-darwin = { asset = "darwin-aarch64"; hash = "sha256-tda8LhPK8U5XyJZh6J79Bz/xYWW0G/5DiCYWQQYJzRA="; };
    x86_64-darwin = { asset = "darwin-x64"; hash = "sha256-pJcud4zOS2oZTX0onzJqphV21x2At6U+naLzc5Vm5f0="; };
  };
  src = sources.${pkgs.stdenv.hostPlatform.system};

  bun = pkgs.bun.overrideAttrs (_: {
    version = bunVersion;
    src = pkgs.fetchurl {
      url = "https://github.com/oven-sh/bun/releases/download/bun-v${bunVersion}/bun-${src.asset}.zip";
      inherit (src) hash;
    };
  });

  # libzip bawaan nixpkgs tanpa OpenSSL, padahal arsip backup memakai enkripsi AES-256.
  zipAes = zip: zip.overrideAttrs (_: {
    buildInputs = [ (pkgs.libzip.override { withOpenssl = true; }) pkgs.pcre2 ];
  });

  # Ekstensi yang dibutuhkan (pdo_pgsql, intl, gd, exif, zip, bcmath) sudah aktif bawaan di nixpkgs.
  # Batas unggah dan zona waktu disamakan dengan docker/php/php.ini.
  php = pkgs.php84.buildEnv {
    extensions = { enabled, all }:
      builtins.filter (ext: ext.extensionName or "" != "zip") enabled ++ [ (zipAes all.zip) ];
    extraConfig = ''
      upload_max_filesize = 10M
      post_max_size = 12M
      date.timezone = Asia/Makassar
    '';
  };
in
pkgs.mkShell {
  # postgresql_17 hanya untuk klien (psql, pg_dump); shell ini tidak menyalakan server.
  packages = [ php php.packages.composer bun pkgs.postgresql_17 ];
}
