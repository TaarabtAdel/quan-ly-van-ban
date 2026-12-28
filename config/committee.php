<?php

return [
    'enabled' => env('COMMITTEE_MODE', true),
    'roles' => ['Quản trị' => 'Quản trị viên', 'Văn thư' => 'Cơ quan Thường trực', 'Trưởng phòng' => 'Lãnh đạo đơn vị', 'Nhân viên' => 'Cán bộ phụ trách', 'Lãnh đạo' => 'Lãnh đạo Ban Chỉ đạo'],
    'sectors' => ['Điều hành', 'Đề án 06', 'Khoa học công nghệ', 'Đổi mới sáng tạo', 'Chuyển đổi số'],
    'sections' => ['Kết quả nổi bật trong tháng', 'Công tác chỉ đạo và kết quả thực hiện nhiệm vụ', 'Hoàn thiện thể chế, cơ chế, chính sách', 'Chuyển đổi số, dữ liệu và dịch vụ công', 'Khoa học, công nghệ và đổi mới sáng tạo', 'Tài chính, nguồn lực', 'Điểm nghẽn và kiến nghị', 'Đối chiếu cam kết và nhiệm vụ tháng tiếp theo'],
    'annexes' => ['Nhiệm vụ, thể chế, phản ánh kiến nghị', 'Dịch vụ công, Đề án 06', 'Dữ liệu, hạ tầng, an toàn thông tin', 'Khoa học, công nghệ, đổi mới sáng tạo', 'Dự toán, giải ngân', 'Kết quả cấp xã, nhân lực', 'Điểm nghẽn, kiến nghị, đối chiếu cam kết'],
    'counts' => [4, 2, 3, 3, 2, 2, 3],
];
