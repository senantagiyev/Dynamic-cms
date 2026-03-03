<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Məhsul Detalı | Peşəkar Dizayn</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .product-img-main {
            width: 100%;
            border-radius: 12px;
            object-fit: cover;
        }
        .thumb-img {
            width: 80px;
            height: 80px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: 0.3s;
            border-radius: 8px;
        }
        .thumb-img:hover, .thumb-img.active {
            border-color: #0d6efd;
        }
        .price-tag {
            font-size: 2rem;
            font-weight: bold;
            color: #198754;
        }
        .old-price {
            text-decoration: line-through;
            color: #6c757d;
            font-size: 1.2rem;
        }
        .nav-tabs .nav-link {
            color: #495057;
            font-weight: 500;
        }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">Brendim</a>
            <div class="ms-auto">
                <button class="btn btn-outline-dark position-relative">
                    <i class="bi bi-cart3"></i> Səbət
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">3</span>
                </button>
            </div>
        </div>
    </nav>

    <main class="container">
        <div class="row g-5">
            <div class="col-lg-6">
                <img src="https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80" class="product-img-main mb-3" alt="Məhsul">
                <div class="d-flex gap-2">
                    <img src="https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=150&q=80" class="thumb-img active">
                    <img src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=150&q=80" class="thumb-img">
                    <img src="https://images.unsplash.com/photo-1572635196237-14b3f281503f?auto=format&fit=crop&w=150&q=80" class="thumb-img">
                </div>
            </div>

            <div class="col-lg-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="#">Ana Səhifə</a></li>
                        <li class="breadcrumb-item"><a href="#">Elektronika</a></li>
                        <li class="breadcrumb-item active">Ağıllı Saat</li>
                    </ol>
                </nav>

                <h1 class="display-5 fw-bold">Premium Smart Watch v2</h1>
                <div class="d-flex align-items-center mb-3">
                    <div class="text-warning me-2">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-half"></i>
                    </div>
                    <span class="text-muted">(124 Rəy)</span>
                </div>

                <div class="mb-4">
                    <span class="price-tag">249.00 AZN</span>
                    <span class="old-price ms-2">320.00 AZN</span>
                    <span class="badge bg-danger ms-2">-22% Endirim</span>
                </div>

                <p class="text-muted">Bu məhsul ən son texnologiya ilə təchiz olunmuşdur. Suya davamlılıq, 5 günlük batareya ömrü və premium dizayn ilə seçilir.</p>

                <div class="mb-4">
                    <label class="form-label fw-bold">Rəng seçimi:</label>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-dark rounded-circle p-2" style="width: 30px; height: 30px; background: black;"></button>
                        <button class="btn btn-outline-secondary rounded-circle p-2" style="width: 30px; height: 30px; background: silver;"></button>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Say:</label>
                        <input type="number" class="form-control" value="1" min="1">
                    </div>
                </div>

                <div class="d-grid gap-2 d-md-flex">
                    <button class="btn btn-primary btn-lg px-5"><i class="bi bi-bag-plus"></i> Səbətə at</button>
                    <button class="btn btn-outline-danger btn-lg"><i class="bi bi-heart"></i></button>
                </div>

                <hr class="my-4">
                <div class="small">
                    <p><i class="bi bi-truck me-2"></i> <strong>Sürətli Çatdırılma:</strong> 24 saat ərzində qapınızda.</p>
                    <p><i class="bi bi-shield-check me-2"></i> <strong>Zəmanət:</strong> 2 illik rəsmi istehsalçı zəmanəti.</p>
                </div>
            </div>
        </div>

        <div class="row mt-5">
            <div class="col-12">
                <ul class="nav nav-tabs" id="productTab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc">Məhsul Təsviri</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="spec-tab" data-bs-toggle="tab" data-bs-target="#spec">Texniki Göstəricilər</button>
                    </li>
                </ul>
                <div class="tab-content border-start border-end border-bottom p-4 bg-white" id="productTabContent">
                    <div class="tab-pane fade show active" id="desc">
                        <h4>Premium Keyfiyyət</h4>
                        <p>Məhsulun daxili hissəsi yüksək keyfiyyətli materiallardan hazırlanmışdır. İstənilən hava şəraitində rahatlıqla istifadə edə bilərsiniz.</p>
                    </div>
                    <div class="tab-pane fade" id="spec">
                        <table class="table">
                            <tr><td>Ekran:</td><td>AMOLED 1.5 inch</td></tr>
                            <tr><td>Batareya:</td><td>450 mAh</td></tr>
                            <tr><td>Bluetooth:</td><td>5.2v</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-dark text-white py-5 mt-5">
        <div class="container text-center">
            <p>&copy; 2024 Brendim - Bütün hüquqlar qorunur.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>