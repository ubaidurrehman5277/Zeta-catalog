<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Product Details' }}</title>
    <link rel="icon" type="image/webp" href="{{ asset('assets/favicon.webp') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f8fafc;
        }

        /* Tab Navigation Styles - Vertical */
        .tabs-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            display: flex;
        }

        .tabs-navigation {
            width: 350px;
            min-width: 350px;
            flex-shrink: 0;
            background: #f8fafc;
            border-right: 2px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            padding: 0;
        }

        .tab-button {
            padding: 16px 20px !important;
            background: transparent !important;
            text-transform: uppercase !important;
            border-color: #e5e5e5 !important;
            font-weight: 500 !important;
            color: #444 !important;
            border: none !important;
            border-bottom: 1px solid #e3e3e3 !important;
            margin: 0 !important;
            height: auto !important;
            text-align: left !important;
            border-radius: 0 !important;
            transition: all 0.3s ease;
        }

        .tab-button:hover {
            color: #334155;
            background: #f1f5f9;
        }

        .tab-button:last-child {
            border-bottom: none !important;
        }

        .tab-button.active {
            color: #fff !important;
            background-color: #095a87 !important;
            font-weight: 700 !important;
            border-right: 4px solid #10b981 !important;
            padding-left: 24px !important;
        }

        .tab-button i {
            margin-right: 12px;
            width: 16px;
        }

        /* Tab Content */
        .tab-content {
            flex: 1;
            padding: 32px;
            display: none;
            width: 100%;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateX(10px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .tab-content h2 {
            margin-bottom: 24px;
        }

        /* Technical Details Table */
        #technical .generic-tec .table-container {
            column-count: 2;
            column-gap: 20px;
            break-inside: avoid;
            width: 100%;
        }

        #technical .generic-tec .table-container .table-data {
            margin-bottom: 20px;
            box-sizing: border-box;
            display: inline-block;
            width: 100%;
            page-break-inside: avoid;
        }

        #technical .generic-tec .table-container .table-row-head {
            font-weight: bold;
            border-bottom: 1px solid #16245A;
            color: #000;
            font-size: 14px;
            padding: 7px 15px;
            text-transform: uppercase;
            background-color: #f8f8f8;
        }

        #technical .generic-tec .table-container .table-data .table-row {
            display: flex;
        }

        #technical .generic-tec .table-container .table-row .table-cell {
            display: inline-block;
            width: 50%;
            padding: 10px;
            border: 1px solid #F4F4F4;
            font-weight: normal;
            color: #000;
            word-break: break-word !important;
            white-space: normal !important;
        }

        /* Specifications Cards */
        .spec-cards-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr;
            gap: 20px;
        }

        .spec-card {
            background: white;
            border-radius: 12px;
            padding: 24px 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            text-align: center;
        }

        .spec-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12);
            border-color: #10b981;
        }

        .spec-card-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #10b981, #34d399);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            color: white;
            font-size: 24px;
        }

        .spec-card-label {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .spec-card-value {
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
        }

        /* Meta Table */
        .meta-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .meta-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table thead {
            background-color: #f8f8f8;
            color: #000;
        }

        .meta-table th {
            padding: 16px 24px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .meta-table td {
            padding: 16px 24px;
            border-bottom: 1px solid #f1f5f9;
            color: #475569;
            font-size: 14px;
        }

        .meta-table tbody tr:hover {
            background: #f8fafc;
        }

        .meta-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Image Gallery */
        .main-image-container {
            position: relative;
            overflow: hidden;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            background: white;
            padding: 20px;
        }

        .main-image {
            width: 100%;
            height: 340px;
            object-fit: contain;
            transition: transform 0.3s ease;
        }

        .thumbnail {
            width: 100%;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .thumbnail:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .thumbnail.active {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        /* Navigation Arrows */
        .nav-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.8);
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            z-index: 10;
        }

        .nav-arrow:hover {
            background: rgba(255, 255, 255, 1);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .nav-arrow.prev {
            left: 10px;
        }

        .nav-arrow.next {
            right: 10px;
        }

        .nav-arrow i {
            font-size: 14px;
            color: #374151;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .tabs-container {
                flex-direction: column;
            }

            .tabs-navigation {
                width: auto;
                min-width: auto;
                border-right: none;
                border-bottom: 2px solid #e2e8f0;
                flex-direction: row;
                overflow-x: auto;
                padding: 0 20px;
            }

            .tab-button {
                border-bottom: none !important;
                margin: 0 5px !important;
                border: 1px solid #e3e3e3 !important;
                border-radius: 6px !important;
                padding: 12px 16px !important;
                white-space: nowrap;
            }

            .tab-button.active {
                border-right: none !important;
                padding-left: 16px !important;
            }

            .tech-specs-grid {
                grid-template-columns: 1fr;
            }

            .spec-cards-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            }

            .tab-content {
                padding: 20px;
            }
        }
    </style>
</head>

<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white border-b border-gray-200 shadow-sm">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <img src="{{ asset('assets/adminlogo/zeta-logo.png') }}" alt="Zeta Logo" class="h-10 w-auto">
                </div>
            </div>
        </div>
    </header>
    <div class="container mx-auto px-4 py-8 max-w-7xl">
        <!-- Main Product Section -->
        <div class="bg-white rounded-xl shadow-sm p-6 mb-8 border border-gray-200">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Image Gallery -->
                <div class="lg:col-span-6">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <!-- Thumbnails -->
                        <div class="hidden lg:block lg:col-span-2 space-y-3">
                            @forelse($imageUrls as $index => $imageUrl)
                                <img src="{{ $imageUrl }}" alt="Thumbnail {{ $index + 1 }}"
                                    class="thumbnail {{ $index === $primaryIndex ? 'active' : '' }}"
                                    onclick="changeMainImage(this, '{{ $imageUrl }}')">
                            @empty
                                <img src="https://via.placeholder.com/100" alt="No Image" class="thumbnail active"
                                    onclick="changeMainImage(this, 'https://bank.morganatlantic.ae/assets/placeholder.png')">
                            @endforelse
                        </div>
                        <!-- Main Image -->
                        <div class="lg:col-span-10">
                            <div class="main-image-container">
                                <img id="mainImg"
                                    src="{{ $imageUrls[$primaryIndex] ?? 'https://bank.morganatlantic.ae/assets/placeholder.png' }}"
                                    alt="Main Product" class="main-image">
                                <button class="nav-arrow prev" onclick="prevImage()">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </button>
                                <button class="nav-arrow next" onclick="nextImage()">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Product Info -->
                <div class="lg:col-span-6 space-y-4">
                    <div class="rounded-lg p-5 border border-gray-200">
                        <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ $title ?? 'Product Title' }}</h1>
                        <div class="space-y-3">
                            <div class="flex justify-between py-2 border-b border-gray-100">
                                <span class="text-sm font-semibold text-gray-600">SKU:</span>
                                <span class="text-sm font-bold text-gray-900">{{ $product->sku ?? 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between py-2 border-b border-gray-100">
                                <span class="text-sm font-semibold text-gray-600">Region:</span>
                                <span class="text-sm font-bold text-gray-900">{{ $region->name ?? 'N/A' }}</span>
                            </div>
                            @if (isset($attributeValues['ean']))
                                <div class="flex justify-between py-2 border-b border-gray-100">
                                    <span class="text-sm font-semibold text-gray-600">EAN / GTIN:</span>
                                    <span
                                        class="text-sm font-bold text-gray-900">{{ $attributeValues['ean']['value'] ?? 'N/A' }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="mt-4">
                            <h3 class="text-sm font-semibold text-gray-700 mb-2"> Short Description</h3>
                            {{-- <p class="text-sm text-gray-600 leading-relaxed">
                                {{ Str::limit($shortDescription ?? '', 150) }}</p> --}}
                            <p class="text-sm text-gray-600 leading-relaxed">
                                {{ Str::limit(strip_tags($shortDescription ?? ''), 150) }}
                            </p>

                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Tabs Section -->
        <div class="tabs-container">
            <!-- Tab Navigation - Vertical -->
            <nav class="tabs-navigation">
                <button class="tab-button active" onclick="switchTab(event, 'description')">
                    <i class="fa-solid fa-align-left"></i>Description
                </button>
                <button class="tab-button" onclick="switchTab(event, 'technical')">
                    <i class="fa-solid fa-cogs"></i>Technical Details
                </button>
                <button class="tab-button" onclick="switchTab(event, 'specifications')">
                    <i class="fa-solid fa-ruler-combined"></i>Specifications
                </button>
                <button class="tab-button" onclick="switchTab(event, 'meta')">
                    <i class="fa-solid fa-tags"></i>SEO Details
                </button>
            </nav>
            <!-- Tab Contents -->
            <div class="tab-content-wrapper">
                <div class="tab-content active" id="description">
                    <div class="prose max-w-none">
                        <h2 class="text-2xl font-bold mb-4 text-gray-900">Product Description</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">{!! $descriptionTab ?? 'No description available.' !!}</p>
                    </div>
                </div>
                <div class="tab-content" id="technical">
                    <h2 class="text-2xl font-bold mb-6 text-gray-900">Technical Specifications</h2>
                    <div class="generic-tec">
                        {!! $technicalDetails ??
                            '<div class="table-container"><div class="table-data"><div class="table-row"><div class="table-cell">No technical details available.</div></div></div></div>' !!}
                    </div>
                </div>
                <div class="tab-content" id="specifications">
                    <h2 class="text-2xl font-bold mb-6 text-gray-900">Physical Specifications</h2>
                    <div class="spec-cards-grid">
                        @if (isset($attributeValues['weight']))
                            <div class="spec-card">
                                <div class="spec-card-icon">
                                    <i class="fa-solid fa-weight-scale"></i>
                                </div>
                                <div class="spec-card-label">Weight</div>
                                <div class="spec-card-value">{{ $attributeValues['weight']['value'] ?? 'N/A' }}</div>
                            </div>
                        @endif
                        @if (isset($attributeValues['width']))
                            <div class="spec-card">
                                <div class="spec-card-icon">
                                    <i class="fa-solid fa-arrows-left-right"></i>
                                </div>
                                <div class="spec-card-label">Width</div>
                                <div class="spec-card-value">{{ $attributeValues['width']['value'] ?? 'N/A' }}</div>
                            </div>
                        @endif
                        @if (isset($attributeValues['height']))
                            <div class="spec-card">
                                <div class="spec-card-icon">
                                    <i class="fa-solid fa-arrows-up-down"></i>
                                </div>
                                <div class="spec-card-label">Height</div>
                                <div class="spec-card-value">{{ $attributeValues['height']['value'] ?? 'N/A' }}</div>
                            </div>
                        @endif
                        @if (isset($attributeValues['length']) || isset($attributeValues['depth']))
                            <div class="spec-card">
                                <div class="spec-card-icon">
                                    <i class="fa-solid fa-ruler"></i>
                                </div>
                                <div class="spec-card-label">Length</div>
                                <div class="spec-card-value">
                                    {{ $attributeValues['length']['value'] ?? ($attributeValues['depth']['value'] ?? 'N/A') }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="tab-content" id="meta">
                    <h2 class="text-2xl font-bold mb-6 text-gray-900">SEO Details</h2>
                    <div class="meta-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Meta Field</th>
                                    <th>Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="font-semibold">Meta Title</td>
                                    <td>{{ $metaTab['meta_title'] ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-semibold">Meta Description</td>
                                    <td>{!! Str::limit($metaTab['meta_description'] ?? 'N/A', 200) !!}</td>
                                </tr>
                                <tr>
                                    <td class="font-semibold">URL Key</td>
                                    <td>{{ $metaTab['url_key'] ?? 'N/A' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        let currentIndex = {{ $primaryIndex ?? 0 }};
        const imageUrls = @json($imageUrls ?? ['https://bank.morganatlantic.ae/assets/placeholder.png']);

        function switchTab(event, tabId) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(content => content.classList.remove('active'));
            // Remove active class from all buttons
            const tabButtons = document.querySelectorAll('.tab-button');
            tabButtons.forEach(button => button.classList.remove('active'));
            // Show selected tab content
            document.getElementById(tabId).classList.add('active');
            // Add active class to clicked button
            event.currentTarget.classList.add('active');
        }

        function changeMainImage(thumbnail, imageSrc) {
            // Remove active class from all thumbnails
            const thumbnails = document.querySelectorAll('.thumbnail');
            thumbnails.forEach(thumb => thumb.classList.remove('active'));
            // Add active class to clicked thumbnail
            thumbnail.classList.add('active');
            // Change main image
            const mainImg = document.getElementById('mainImg');
            mainImg.src = imageSrc;
            // Update current index
            const thumbIndex = Array.from(thumbnails).indexOf(thumbnail);
            if (thumbIndex !== -1) {
                currentIndex = thumbIndex;
            }
        }

        function nextImage() {
            currentIndex = (currentIndex + 1) % imageUrls.length;
            updateImage();
        }

        function prevImage() {
            currentIndex = (currentIndex - 1 + imageUrls.length) % imageUrls.length;
            updateImage();
        }

        function updateImage() {
            const mainImg = document.getElementById('mainImg');
            mainImg.src = imageUrls[currentIndex];
            // Update thumbnails active state
            const thumbnails = document.querySelectorAll('.thumbnail');
            thumbnails.forEach((thumb, idx) => {
                if (idx === currentIndex) {
                    thumb.classList.add('active');
                } else {
                    thumb.classList.remove('active');
                }
            });
        }
    </script>
</body>

</html>
