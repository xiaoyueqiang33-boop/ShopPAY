-- 演示商品（安装脚本默认没有商品数据）
INSERT INTO `products`
(`name`, `image`, `price`, `original_price`, `description`, `category_id`, `sort_order`, `status`, `sales_count`)
VALUES
('iPhone 15 Pro Max 256GB 原色钛金属', '', 9999.00, 10999.00, 'A17 Pro 芯片，钛金属机身，4800万像素主摄。', 1, 1, 1, 2341),
('Sony WH-1000XM5 无线降噪耳机', '', 2299.00, 2899.00, '旗舰降噪，30小时续航，多设备连接。', 1, 2, 1, 1823),
('小米14 Ultra 徕卡光学套装', '', 5999.00, 6499.00, '骁龙8 Gen3，徕卡专业影像，2K 屏幕。', 1, 3, 1, 3421),
('iPad Air M2 11英寸 256GB', '', 4799.00, 5199.00, 'M2 芯片，轻薄高刷，支持 Apple Pencil Pro。', 1, 4, 1, 4521),
('星巴克臻选咖啡豆礼盒 250g×3', '', 298.00, 368.00, '精选产地拼配，适合手冲与意式。', 2, 5, 1, 3200),
('三只松鼠坚果大礼包 1458g', '', 89.90, 129.00, '混合坚果年货礼盒，休闲零食。', 2, 6, 1, 12500),
('优衣库 男装 圆领短袖T恤', '', 79.00, 99.00, '纯棉亲肤，多色可选，日常百搭。', 2, 7, 1, 23100),
('得到APP 年度VIP会员卡', '', 365.00, 399.00, '听书、课程、电子书畅听一年。', 4, 8, 1, 8900);

-- 演示用户稍后由 PHP 写入密码哈希
INSERT INTO `users`
(`username`, `password`, `nickname`, `avatar`, `phone`, `balance`, `frozen_balance`, `group_id`, `status`, `review_status`)
VALUES
('demo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '演示用户', '', '13800138000', 1288.00, 0.00, 1, 1, 1);
-- 注意：上面密码哈希是占位（password），容器启动后会改成 demo123
