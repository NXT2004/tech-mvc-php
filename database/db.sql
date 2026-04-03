create table discount
(
    id             varchar(20)                                      not null
        primary key,
    tenKM          varchar(100)                                     null,
    loaiKM         enum ('percent', 'flat_money') default 'percent' null,
    giaTri         decimal(10, 2)                                   null,
    total_uses     int                            default 0         null,
    used_count     int                            default 0         null,
    per_user_limit int                            default 1         null,
    ngayBatDau     date                                             null,
    ngayKetThuc    date                                             null,
    trangThai      enum ('active', 'expired')     default 'active'  null
)
    collate = utf8mb4_unicode_ci;

create table feedback_categories
(
    id         int auto_increment
        primary key,
    key_name   varchar(50)                            not null,
    title      varchar(100)                           not null,
    is_active  tinyint(1) default 1                   not null,
    created_at datetime   default current_timestamp() null,
    constraint unique_feedback_key
        unique (key_name)
)
    collate = utf8mb4_unicode_ci;

create table home_modules
(
    id          int auto_increment
        primary key,
    module_key  varchar(50)                            not null,
    title       varchar(100)                           null,
    config_json longtext collate utf8mb4_bin           null
        check (json_valid(`config_json`)),
    position    int        default 0                   null,
    is_active   tinyint(1) default 1                   null,
    created_at  datetime   default current_timestamp() null,
    updated_at  datetime   default current_timestamp() null on update current_timestamp(),
    constraint unique_module_key
        unique (module_key)
)
    collate = utf8mb4_unicode_ci;

create table loaisp
(
    id         varchar(20) not null
        primary key,
    tenLoaiSP  varchar(30) not null,
    moTaLoaiSP text        not null
)
    collate = utf8mb4_unicode_ci;

create table discount_categories
(
    id          int auto_increment
        primary key,
    discount_id varchar(20) not null,
    category_id varchar(20) not null,
    constraint fk_discount_categories_category
        foreign key (category_id) references loaisp (id)
            on delete cascade,
    constraint fk_discount_categories_discount
        foreign key (discount_id) references discount (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create index idx_discount_category
    on discount_categories (discount_id, category_id);

create table nhacungcap
(
    id         varchar(20)                                             not null
        primary key,
    tenNCC     varchar(100)                                            not null,
    email      varchar(100)                                            null,
    dienThoai  varchar(20)                                             null,
    diaChi     text                                                    null,
    website    varchar(255)                                            null,
    hopDong    text                                                    null,
    moTa       text                                                    null,
    trangThai  enum ('active', 'inactive') default 'active'            null,
    created_at datetime                    default current_timestamp() not null
)
    collate = utf8mb4_unicode_ci;

create table discount_suppliers
(
    id          int auto_increment
        primary key,
    discount_id varchar(20) not null,
    supplier_id varchar(20) not null,
    constraint fk_discount_suppliers_discount
        foreign key (discount_id) references discount (id)
            on delete cascade,
    constraint fk_discount_suppliers_supplier
        foreign key (supplier_id) references nhacungcap (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create index idx_discount_supplier
    on discount_suppliers (discount_id, supplier_id);

create table post
(
    id          varchar(20)          not null
        primary key,
    tieuDe      varchar(255)         not null,
    noiDung     text                 not null,
    hinhAnh     text                 not null,
    ngayDang    datetime             not null,
    isPublished tinyint(1) default 0 not null
);

create table purchase_order
(
    id            varchar(20)                                                                    not null
        primary key,
    supplier_id   varchar(20)                                                                    not null,
    order_date    datetime                                           default current_timestamp() not null,
    expected_date datetime                                                                       null,
    total_amount  decimal(15, 2)                                                                 null,
    status        enum ('draft', 'ordered', 'received', 'cancelled') default 'draft'             not null,
    note          text                                                                           null,
    created_at    datetime                                           default current_timestamp() not null,
    updated_at    datetime                                           default current_timestamp() null on update current_timestamp(),
    constraint fk_po_supplier
        foreign key (supplier_id) references nhacungcap (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create table sp
(
    idLoaiSP  varchar(20)                  not null,
    idNCC     varchar(20)                  not null,
    id        varchar(20)                  not null
        primary key,
    tenSP     varchar(50)                  not null,
    hinhAnh   text                         not null,
    soLuong   int                          not null,
    giaNhap   decimal(15, 2)               not null,
    giaXuat   decimal(15, 2)               not null,
    khuyenMai int                          not null,
    moTaSP    text collate utf8_unicode_ci null,
    ngayTao   date                         not null,
    constraint fk_sp_loaisp
        foreign key (idLoaiSP) references loaisp (id)
            on delete cascade,
    constraint fk_sp_nhacungcap
        foreign key (idNCC) references nhacungcap (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create table discount_products
(
    id          int auto_increment
        primary key,
    discount_id varchar(20) not null,
    product_id  varchar(20) not null,
    constraint fk_discount_products_discount
        foreign key (discount_id) references discount (id)
            on delete cascade,
    constraint fk_discount_products_sp
        foreign key (product_id) references sp (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create index idx_discount_product
    on discount_products (discount_id, product_id);

create table inventory
(
    id         int auto_increment
        primary key,
    product_id varchar(20)                          not null,
    stock      int      default 0                   null,
    updated_at datetime default current_timestamp() null,
    constraint fk_inventory_product
        foreign key (product_id) references sp (id)
)
    collate = utf8mb4_unicode_ci;

create table inventory_logs
(
    id          int auto_increment
        primary key,
    product_id  varchar(20)                          not null,
    change_type enum ('import', 'export', 'adjust')  not null,
    quantity    int                                  not null,
    note        varchar(255)                         null,
    created_at  datetime default current_timestamp() null,
    constraint fk_invlog_product
        foreign key (product_id) references sp (id)
)
    collate = utf8mb4_unicode_ci;

create table purchase_order_items
(
    id                int auto_increment
        primary key,
    purchase_order_id varchar(20)    not null,
    product_id        varchar(20)    not null,
    quantity          int            not null,
    cost_price        decimal(15, 2) not null,
    subtotal          decimal(15, 2) not null,
    constraint fk_poi_product
        foreign key (product_id) references sp (id)
            on delete cascade,
    constraint fk_poi_purchase_order
        foreign key (purchase_order_id) references purchase_order (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create table users
(
    id                 int auto_increment
        primary key,
    username           varchar(50)                            not null,
    email              varchar(60)                            not null,
    password           varchar(255)                           not null,
    verification_token varchar(10)                            not null,
    created_at         date       default current_timestamp() null,
    is_verified        tinyint(1) default 0                   null,
    role               tinyint    default 0                   not null,
    is_disabled        bit        default b'0'                not null,
    constraint username
        unique (username)
);

create table cart
(
    id         varchar(20)                          not null
        primary key,
    user_id    int                                  not null,
    created_at datetime default current_timestamp() not null,
    updated_at datetime default current_timestamp() null on update current_timestamp(),
    constraint fk_cart_user
        foreign key (user_id) references users (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create index idx_cart_user
    on cart (user_id);

create table cart_items
(
    id         varchar(20)                          not null
        primary key,
    cart_id    varchar(20)                          not null,
    product_id varchar(20)                          not null,
    quantity   int      default 1                   not null,
    price      decimal(15, 2)                       not null,
    created_at datetime default current_timestamp() not null,
    constraint fk_cart_items_cart
        foreign key (cart_id) references cart (id)
            on delete cascade,
    constraint fk_cart_items_sp
        foreign key (product_id) references sp (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create index idx_cart_items_cart
    on cart_items (cart_id);

create index idx_cart_items_product
    on cart_items (product_id);

create table discount_usage
(
    id          int auto_increment
        primary key,
    discount_id varchar(20)                          not null,
    user_id     int                                  not null,
    used_at     datetime default current_timestamp() null,
    constraint fk_discount_usage_discount
        foreign key (discount_id) references discount (id)
            on delete cascade,
    constraint fk_discount_usage_user
        foreign key (user_id) references users (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create index idx_discount_usage
    on discount_usage (discount_id, user_id);

create table feedback
(
    id          int auto_increment
        primary key,
    user_id     int                                                                             null,
    category_id int                                                                             null,
    title       varchar(255)                                                                    not null,
    message     text                                                                            not null,
    status      enum ('pending', 'reviewing', 'resolved', 'closed') default 'pending'           not null,
    ip_address  varchar(45)                                                                     null,
    created_at  datetime                                            default current_timestamp() null,
    constraint fk_feedback_category
        foreign key (category_id) references feedback_categories (id)
            on delete set null,
    constraint fk_feedback_user
        foreign key (user_id) references users (id)
            on delete set null
)
    collate = utf8mb4_unicode_ci;

create table orders
(
    id               varchar(20)                                                                      not null
        primary key,
    idUser           int                                                                              not null,
    maOrder          varchar(50)                                                                      null,
    tongTien         decimal(15, 2)                                                                   not null,
    nguoiNhan        varchar(50)                                                                      not null,
    email            varchar(60)                                                                      not null,
    dienThoai        varchar(20)                                                                      not null,
    diaChi           text                                                                             not null,
    created_at       date                                                 default current_timestamp() not null,
    transaction_info varchar(10)                                          default 'pending'           not null,
    info             enum ('requesting', 'shipping', 'done', 'cancelled') default 'requesting'        null,
    constraint fk_orders_user
        foreign key (idUser) references users (id)
            on delete cascade
);

create table order_detail
(
    id        varchar(20)    not null
        primary key,
    idOrder   varchar(20)    not null,
    idSP      varchar(20)    not null,
    loaiSP    varchar(20)    null,
    tenSP     varchar(50)    not null,
    hinhAnh   text           not null,
    soLuong   int            not null,
    gia       decimal(15, 2) not null,
    khuyenMai int            not null,
    tongTien  decimal(15, 2) not null,
    constraint fk_orderdetail_order
        foreign key (idOrder) references orders (id)
            on delete cascade
);

create table ratings
(
    id                varchar(50)                            not null
        primary key,
    product_id        varchar(20)                            null,
    user_id           int                                    null,
    rating            tinyint                                not null,
    title             varchar(255)                           null,
    comment           text                                   null,
    is_visible        tinyint(1) default 1                   not null,
    verified_purchase tinyint(1) default 0                   not null,
    ip_address        varchar(45)                            null,
    created_at        datetime   default current_timestamp() not null,
    constraint fk_ratings_sp
        foreign key (product_id) references sp (id)
            on delete cascade,
    constraint fk_ratings_user
        foreign key (user_id) references users (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create table rating_images
(
    id         int auto_increment
        primary key,
    rating_id  varchar(50)                          not null,
    file_path  varchar(255)                         not null,
    file_name  varchar(255)                         null,
    created_at datetime default current_timestamp() not null,
    constraint fk_ratingimages_rating
        foreign key (rating_id) references ratings (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create index rating_id
    on rating_images (rating_id);

create index is_visible
    on ratings (is_visible, product_id);

create index product_id
    on ratings (product_id);

create index user_id
    on ratings (user_id);

create table wishlist
(
    id         varchar(20)                          not null
        primary key,
    user_id    int                                  not null,
    name       varchar(100)                         null,
    created_at datetime default current_timestamp() not null,
    constraint fk_wishlist_user
        foreign key (user_id) references users (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create index idx_wishlist_user
    on wishlist (user_id);

create table wishlist_items
(
    id          int auto_increment
        primary key,
    wishlist_id varchar(20)                          not null,
    product_id  varchar(20)                          not null,
    note        varchar(255)                         null,
    added_at    datetime default current_timestamp() not null,
    constraint uniq_wishlist_product
        unique (wishlist_id, product_id),
    constraint fk_wishlist_items_product
        foreign key (product_id) references sp (id)
            on delete cascade,
    constraint fk_wishlist_items_wishlist
        foreign key (wishlist_id) references wishlist (id)
            on delete cascade
)
    collate = utf8mb4_unicode_ci;

create index idx_wishlist_items_product
    on wishlist_items (product_id);


