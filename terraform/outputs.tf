output "url" {
  value = "https://${local.host}"
}

output "ip_address" {
  value = aws_lightsail_static_ip.app.ip_address
}
