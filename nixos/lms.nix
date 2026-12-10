{ pkgs, ... }:

# Optional NixOS module for the CeLOE LMS server (Cloudflare Zero Trust Tunnel setup).
# No firewall ports (80/443/3306) need to be opened when routing via `tunnel_net`.
# Import from /etc/nixos/configuration.nix if you want automated nightly DB backups:
#   imports = [ /home/aselabhead/projects/IMPAL_Kelompok8_MieAyamJabrig/nixos/lms.nix ];
let
  backupDir = "/var/lib/lms/backups";
in {
  virtualisation.docker.enable = true;

  # Create host backup directory on every boot
  systemd.tmpfiles.rules = [
    "d ${backupDir} 0750 root root -"
  ];

  # Nightly MariaDB backup (keeps last 7 days)
  systemd.timers.lms-backup = {
    wantedBy = [ "timers.target" ];
    timerConfig = { OnCalendar = "daily"; Persistent = true; };
  };
  systemd.services.lms-backup = {
    description = "CeLOE LMS nightly MariaDB backup";
    path = [ pkgs.docker pkgs.gzip pkgs.findutils pkgs.coreutils ];
    serviceConfig.Type = "oneshot";
    script = ''
      docker exec lms-db sh -c \
        'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction --databases "$MARIADB_DATABASE"' \
        | gzip > ${backupDir}/lms-$(date +%F).sql.gz
      find ${backupDir} -name 'lms-*.sql.gz' -mtime +7 -delete
    '';
  };
}
