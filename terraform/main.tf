terraform {
  required_version = ">= 1.10"

  required_providers {
    aws = {
      source  = "hashicorp/aws"
      version = "~> 5.0"
    }
  }

  backend "s3" {}
}

provider "aws" {
  region  = var.aws_region
  profile = var.aws_profile
}

locals {
  host = var.domain != "" ? var.domain : "${replace(aws_lightsail_static_ip.app.ip_address, ".", "-")}.sslip.io"
}

resource "aws_lightsail_static_ip" "app" {
  name = var.name
}

resource "aws_lightsail_instance" "app" {
  name              = "${var.name}-server"
  availability_zone = "${var.aws_region}a"
  blueprint_id      = "ubuntu_24_04"
  bundle_id         = var.bundle_id

  user_data = join("\n", [
    "cat > /root/proofrun-setup.sh <<'PROOFRUN_SETUP'",
    templatefile("${path.module}/server.sh.tftpl", {
      host         = local.host
      repository   = var.repository
      branch       = var.branch
      admin_email  = var.admin_email
      runner_image = var.runner_image
    }),
    "PROOFRUN_SETUP",
    "bash /root/proofrun-setup.sh",
  ])

  dynamic "add_on" {
    for_each = var.daily_snapshots ? [1] : []

    content {
      type          = "AutoSnapshot"
      snapshot_time = "03:00"
      status        = "Enabled"
    }
  }

  lifecycle {
    prevent_destroy = true
    ignore_changes  = [user_data]
  }
}

resource "aws_lightsail_static_ip_attachment" "app" {
  static_ip_name = aws_lightsail_static_ip.app.name
  instance_name  = aws_lightsail_instance.app.name
}

resource "aws_lightsail_instance_public_ports" "app" {
  instance_name = aws_lightsail_instance.app.name

  port_info {
    protocol  = "tcp"
    from_port = 80
    to_port   = 80
  }

  port_info {
    protocol  = "tcp"
    from_port = 443
    to_port   = 443
  }

  port_info {
    protocol          = "tcp"
    from_port         = 22
    to_port           = 22
    cidr_list_aliases = ["lightsail-connect"]
  }
}
