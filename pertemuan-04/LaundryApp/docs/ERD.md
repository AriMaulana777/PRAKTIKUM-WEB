# ERD MVP (Mermaid)
Tempel ke https://mermaid.live atau lihat langsung di GitHub/VS Code (ekstensi Mermaid).

```mermaid
erDiagram
    roles ||--o{ users : has
    users }o--o{ branches : "user_branch"
    branches ||--o{ orders : has
    customers ||--o{ orders : places
    users ||--o{ orders : creates
    orders ||--|{ order_items : contains
    services ||--o{ order_items : "snapshot of"
    order_items ||--o{ item_status_histories : tracks
    service_categories ||--o{ services : groups  %% service_categories.production_stages (JSON)
    branches ||--o{ branch_service_prices : sets
    services ||--o{ branch_service_prices : priced
    orders ||--o{ payments : paid_by
    payment_methods ||--o{ payments : via
    cash_sessions ||--o{ payments : includes
    branches ||--o{ cash_sessions : has
    users ||--o{ cash_sessions : opens
    orders ||--o{ complaints : receives
    users ||--o{ audit_logs : acts
    branches ||--o{ number_sequences : numbers

    orders { bigint id PK
      bigint branch_id FK
      bigint customer_id FK
      string order_number UK
      string status
      string payment_status
      bigint total_amount
      bigint paid_amount }
    order_items { bigint id PK
      bigint order_id FK
      string service_name_snapshot
      string unit_snapshot
      decimal quantity
      bigint unit_price
      bigint subtotal
      string status }
    payments { bigint id PK
      bigint order_id FK
      bigint payment_method_id FK
      bigint cash_session_id FK
      string payment_number UK
      bigint amount
      string idempotency_key UK }
```
