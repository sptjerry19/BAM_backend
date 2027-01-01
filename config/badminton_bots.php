<?php

/** Accounts that play the badminton game when nobody else is there. They are made by `php artisan badminton:bots`. */
return [
    // How many strengths the match server knows. The accounts are spread evenly over them.
    'levels' => 10,
    // XP they start with, picked at random between these two: levels 1 to 5 in the game.
    'xp' => [0, 999],
    // Invented nicknames. Names that somebody has already are passed over, so keep more than there are accounts.
    'names' => [
        'Cầu Bay Đêm', 'Vợt Tre', 'Mèo Lười', 'Tuấn Smash', 'Bống Bống', 'Lá Mùa Thu', 'Gấu Béo', 'Cáo Nhỏ',
        'Sóc Nâu', 'Trà Đá Vỉa Hè', 'Chuối Chiên', 'Bánh Mì Không', 'Phở Tái', 'Cơm Tấm', 'Bún Bò 79', 'Ốc Len',
        'Cua Đồng', 'Tôm Tích', 'Nắng Hạ', 'Mưa Rào', 'Gió Biển', 'Mây Trắng', 'Sương Sớm', 'Hoàng Hôn Tím',
        'Zin Zin', 'Tí Quậy', 'Bi Ve', 'Cu Tèo 2k', 'Mít Ướt', 'Khoai Lang', 'Bắp Rang', 'Đậu Phộng',
        'Lưới Thủng', 'Cầu Lông Vịt', 'Vợt Cong', 'Đập Hụt', 'Bỏ Nhỏ', 'Cú Trái', 'Giao Ngắn', 'Tay Mơ',
        'Lão Làng Q7', 'Dân Văn Phòng', 'Tan Ca 5h', 'Cuối Tuần', 'Thức Khuya', 'Ngủ Nướng', 'Đi Bộ', 'Chạy Chậm',
        'Sâu Róm', 'Kiến Lửa', 'Ong Vàng', 'Chim Sẻ', 'Cú Mèo', 'Vịt Bầu', 'Cá Cơm', 'Rùa Con',
        'Kẹo Dừa', 'Chè Bưởi', 'Sữa Chua', 'Nước Mía', 'Cà Phê Muối', 'Bạc Xỉu', 'Trà Sen', 'Sinh Tố Bơ',
        'Hạt Dẻ', 'Lúa Non', 'Rơm Vàng', 'Diều Giấy', 'Pháo Đất', 'Bập Bênh', 'Cầu Vồng', 'Đom Đóm',
        'Sao Hôm', 'Trăng Khuyết', 'Than Củi', 'Đá Cuội', 'Sóng Ngầm', 'Bụi Phấn', 'Mực Tím', 'Giày Rách',
        'Áo Số 8', 'Ghế Đá', 'Xe Đạp Cũ', 'Ổi Xanh', 'Me Chua', 'Cóc Dầm', 'Dưa Leo', 'Ớt Hiểm',
    ],
];
