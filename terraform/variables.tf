variable "name" {
  type    = string
  default = "proofrun"
}

variable "aws_region" {
  type    = string
  default = "eu-west-2"
}

variable "aws_profile" {
  type    = string
  default = "personal"
}

variable "bundle_id" {
  type        = string
  default     = "micro_3_0"
  description = "Lightsail size. micro_3_0 is 1 GB at $7 a month, nano_3_0 is 512 MB at $5."
}

variable "domain" {
  type        = string
  default     = ""
  description = "Leave empty to use a free sslip.io name for the server's address."
}

variable "repository" {
  type    = string
  default = "https://github.com/Elliot-putt/proofrun.git"
}

variable "branch" {
  type    = string
  default = "main"
}

variable "admin_email" {
  type        = string
  description = "The account allowed to create the GitHub App."
}

variable "runner_image" {
  type        = string
  default     = ""
  description = "Published runner image, such as docker.io/name/proofrun-runner:1.0.0. The server has no Docker, so Deploy runner needs this."
}

variable "daily_snapshots" {
  type    = bool
  default = true
}
