# Booking Deposits API Documentation

## Base URL
`api/booking-deposits`

## Authentication
All endpoints require authentication using `auth:sanctum` middleware.

## Endpoints

### 1. Create Booking Deposit
**Record a new deposit for a booking**

- **URL**: `/deposits`
- **Method**: `POST`
- **Description**: Creates a new deposit record for a booking with payment details.
- **Request Body**:
  ```json
  {
    "booking_id": "BK001",
    "guest_name": "John Smith",
    "amount": 50000,
    "payment_method": "cash",
    "description": "Initial deposit",
    "received_by": 5,
    "total_amount": 500000
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Booking deposit created successfully",
    "data": {
      "id": 1,
      "booking_id": "BK001",
      "guest_name": "John Smith",
      "amount": 50000,
      "date": "2024-03-20 10:30:00",
      "payment_method": "cash",
      "description": "Initial deposit",
      "status": "pending",
      "received_by": {
        "id": 5,
        "name": "Mary Johnson"
      },
      "received_date": "2024-03-20 10:30:00",
      "allocated_by": null,
      "allocation_date": null,
      "total_amount": 500000,
      "created_at": "2024-03-20 10:30:00"
    }
  }
  ```

### 2. Get Booking Deposits
**Retrieve all booking deposits with filtering and date range support**

- **URL**: `/deposits`
- **Method**: `GET`
- **Description**: Gets all booking deposits with optional filtering and date range support.
- **Query Parameters**:
  - `start_date` (optional): Start date for filtering (YYYY-MM-DD)
  - `end_date` (optional): End date for filtering (YYYY-MM-DD)
  - `status` (optional): Filter by status (`pending`, `allocated`)
  - `payment_method` (optional): Filter by payment method (`cash`, `card`, `mobile`)
  - `search` (optional): Search by booking ID, guest name, or description
  - `received_by` (optional): Filter by receiver user ID
  - `allocated_by` (optional): Filter by allocator user ID
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Booking deposits retrieved successfully",
    "data": [
      {
        "id": 1,
        "booking_id": "BK001",
        "guest_name": "John Smith",
        "amount": 50000,
        "date": "2024-03-20 10:30:00",
        "payment_method": "cash",
        "description": "Initial deposit",
        "status": "allocated",
        "received_by": {
          "id": 5,
          "name": "Mary Johnson"
        },
        "received_date": "2024-03-20 10:30:00",
        "allocated_by": {
          "id": 3,
          "name": "John Doe"
        },
        "allocation_date": "2024-03-20 11:00:00",
        "total_amount": 500000,
        "created_at": "2024-03-20 10:30:00",
        "updated_at": "2024-03-20 11:00:00"
      }
    ]
  }
  ```

### 3. Allocate Deposit
**Allocate a pending deposit to a booking**

- **URL**: `/deposits/{id}/allocate`
- **Method**: `PUT`
- **Description**: Allocates a pending deposit to its corresponding booking.
- **Request Body**:
  ```json
  {
    "allocated_by": 3,
    "notes": "Deposit allocated to room 101"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Deposit allocated successfully",
    "data": {
      "id": 1,
      "status": "allocated",
      "allocated_by": {
        "id": 3,
        "name": "John Doe"
      },
      "allocation_date": "2024-03-20 11:00:00",
      "notes": "Deposit allocated to room 101",
      "updated_at": "2024-03-20 11:00:00"
    }
  }
  ```

### 4. Update Deposit Details
**Update deposit information**

- **URL**: `/deposits/{id}`
- **Method**: `PUT`
- **Description**: Updates deposit details such as amount, description, or payment method.
- **Request Body**:
  ```json
  {
    "amount": 75000,
    "description": "Updated deposit amount",
    "payment_method": "card"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Deposit updated successfully",
    "data": {
      "id": 1,
      "amount": 75000,
      "description": "Updated deposit amount",
      "payment_method": "card",
      "updated_at": "2024-03-20 12:00:00"
    }
  }
  ```

### 5. Get Deposit Statistics
**Retrieve deposit statistics for a date range**

- **URL**: `/deposits/statistics`
- **Method**: `GET`
- **Description**: Gets comprehensive deposit statistics and summaries for a specific date range.
- **Query Parameters**:
  - `start_date` (required): Start date for statistics (YYYY-MM-DD)
  - `end_date` (required): End date for statistics (YYYY-MM-DD)
  - `payment_method` (optional): Filter by payment method
  - `status` (optional): Filter by deposit status
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Deposit statistics retrieved successfully",
    "data": {
      "summary": {
        "total_deposits": 45,
        "total_amount": 2500000,
        "allocated_deposits": 32,
        "allocated_amount": 1800000,
        "pending_deposits": 13,
        "pending_amount": 700000,
        "average_deposit": 55555.56
      },
      "deposits_by_status": [
        {
          "status": "allocated",
          "count": 32,
          "amount": 1800000,
          "percentage": 71.1
        },
        {
          "status": "pending",
          "count": 13,
          "amount": 700000,
          "percentage": 28.9
        }
      ],
      "deposits_by_payment_method": [
        {
          "payment_method": "cash",
          "count": 20,
          "amount": 1200000,
          "percentage": 44.4
        },
        {
          "payment_method": "card",
          "count": 15,
          "amount": 800000,
          "percentage": 33.3
        },
        {
          "payment_method": "mobile",
          "count": 10,
          "amount": 500000,
          "percentage": 22.2
        }
      ],
      "deposits_by_receiver": [
        {
          "receiver_id": 5,
          "receiver_name": "Mary Johnson",
          "total_deposits": 15,
          "total_amount": 750000,
          "allocated_deposits": 12,
          "pending_deposits": 3
        }
      ],
      "deposits_by_allocator": [
        {
          "allocator_id": 3,
          "allocator_name": "John Doe",
          "total_allocations": 25,
          "total_amount": 1400000
        }
      ],
      "daily_deposit_trends": [
        {
          "date": "2024-03-20",
          "total_deposits": 8,
          "total_amount": 450000,
          "allocated_deposits": 6,
          "pending_deposits": 2
        },
        {
          "date": "2024-03-21",
          "total_deposits": 12,
          "total_amount": 680000,
          "allocated_deposits": 9,
          "pending_deposits": 3
        }
      ],
      "top_booking_deposits": [
        {
          "booking_id": "BK001",
          "guest_name": "John Smith",
          "total_deposits": 3,
          "total_amount": 150000,
          "status": "allocated"
        },
        {
          "booking_id": "BK002",
          "guest_name": "Sarah Johnson",
          "total_deposits": 2,
          "total_amount": 100000,
          "status": "allocated"
        }
      ]
    }
  }
  ```

### 6. Get Receiver Performance Report
**Retrieve performance metrics for deposit receivers**

- **URL**: `/deposits/reports/receiver-performance`
- **Method**: `GET`
- **Description**: Gets detailed performance metrics for staff who receive deposits.
- **Query Parameters**:
  - `start_date` (required): Start date for the report (YYYY-MM-DD)
  - `end_date` (required): End date for the report (YYYY-MM-DD)
  - `receiver_id` (optional): Specific receiver ID
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Receiver performance report retrieved successfully",
    "data": {
      "receivers": [
        {
          "receiver_id": 5,
          "receiver_name": "Mary Johnson",
          "total_deposits": 15,
          "total_amount": 750000,
          "allocated_deposits": 12,
          "pending_deposits": 3,
          "average_deposit": 50000,
          "performance_score": 8.5
        }
      ],
      "performance_metrics": {
        "average_deposits_per_day": 7.5,
        "average_deposit_amount": 55555.56,
        "total_receivers": 3,
        "allocation_rate": 80.0
      }
    }
  }
  ```

### 7. Get Allocator Performance Report
**Retrieve performance metrics for deposit allocators**

- **URL**: `/deposits/reports/allocator-performance`
- **Method**: `GET`
- **Description**: Gets detailed performance metrics for staff who allocate deposits.
- **Query Parameters**:
  - `start_date` (required): Start date for the report (YYYY-MM-DD)
  - `end_date` (required): End date for the report (YYYY-MM-DD)
  - `allocator_id` (optional): Specific allocator ID
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Allocator performance report retrieved successfully",
    "data": {
      "allocators": [
        {
          "allocator_id": 3,
          "allocator_name": "John Doe",
          "total_allocations": 25,
          "total_amount": 1400000,
          "average_allocation_time": "2.5 hours",
          "performance_score": 9.2
        }
      ],
      "performance_metrics": {
        "average_allocations_per_day": 12.5,
        "average_allocation_amount": 56000,
        "total_allocators": 2,
        "average_allocation_time": "2.8 hours"
      }
    }
  }
  ```

### 8. Get Payment Method Analysis Report
**Retrieve analysis of deposits by payment method**

- **URL**: `/deposits/reports/payment-method-analysis`
- **Method**: `GET`
- **Description**: Gets detailed analysis of deposits by payment method for a date range.
- **Query Parameters**:
  - `start_date` (required): Start date for the report (YYYY-MM-DD)
  - `end_date` (required): End date for the report (YYYY-MM-DD)
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Payment method analysis report retrieved successfully",
    "data": {
      "payment_methods": [
        {
          "payment_method": "cash",
          "total_deposits": 20,
          "total_amount": 1200000,
          "allocated_deposits": 15,
          "pending_deposits": 5,
          "average_deposit": 60000,
          "percentage": 44.4
        },
        {
          "payment_method": "card",
          "total_deposits": 15,
          "total_amount": 800000,
          "allocated_deposits": 12,
          "pending_deposits": 3,
          "average_deposit": 53333.33,
          "percentage": 33.3
        },
        {
          "payment_method": "mobile",
          "total_deposits": 10,
          "total_amount": 500000,
          "allocated_deposits": 5,
          "pending_deposits": 5,
          "average_deposit": 50000,
          "percentage": 22.2
        }
      ],
      "trends": [
        {
          "date": "2024-03-20",
          "cash_deposits": 8,
          "card_deposits": 5,
          "mobile_deposits": 3
        },
        {
          "date": "2024-03-21",
          "cash_deposits": 12,
          "card_deposits": 10,
          "mobile_deposits": 7
        }
      ]
    }
  }
  ```

### 9. Get Booking Deposit Summary Report
**Retrieve summary of deposits by booking**

- **URL**: `/deposits/reports/booking-summary`
- **Method**: `GET`
- **Description**: Gets summary of deposits grouped by booking for a date range.
- **Query Parameters**:
  - `start_date` (required): Start date for the report (YYYY-MM-DD)
  - `end_date` (required): End date for the report (YYYY-MM-DD)
  - `booking_id` (optional): Specific booking ID
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Booking deposit summary report retrieved successfully",
    "data": {
      "bookings": [
        {
          "booking_id": "BK001",
          "guest_name": "John Smith",
          "total_deposits": 3,
          "total_amount": 150000,
          "allocated_amount": 150000,
          "pending_amount": 0,
          "status": "fully_allocated",
          "deposits": [
            {
              "id": 1,
              "amount": 50000,
              "date": "2024-03-20 10:30:00",
              "payment_method": "cash",
              "status": "allocated"
            },
            {
              "id": 2,
              "amount": 30000,
              "date": "2024-03-21 14:20:00",
              "payment_method": "mobile",
              "status": "allocated"
            },
            {
              "id": 3,
              "amount": 70000,
              "date": "2024-03-22 09:15:00",
              "payment_method": "card",
              "status": "allocated"
            }
          ]
        }
      ],
      "summary": {
        "total_bookings": 15,
        "fully_allocated_bookings": 12,
        "partially_allocated_bookings": 3,
        "total_deposit_amount": 2500000,
        "total_allocated_amount": 2200000,
        "total_pending_amount": 300000
      }
    }
  }
  ```

## Status Values

### Deposit Statuses
- `pending` - Deposit received but not yet allocated to booking
- `allocated` - Deposit has been allocated to the corresponding booking

### Payment Methods
- `cash` - Cash payment
- `card` - Credit/Debit card payment
- `mobile` - Mobile money payment

## Error Responses

### Validation Error
```json
{
  "status": 102,
  "message": "Required parameters are missing",
  "errors": {
    "booking_id": ["The booking id field is required."],
    "amount": ["The amount field is required."],
    "payment_method": ["The payment method field is required."]
  }
}
```

### Deposit Not Found
```json
{
  "status": 404,
  "message": "No query results for model [App\\HotelManagement\\Models\\BookingDeposit] 1"
}
```

### Invalid Amount
```json
{
  "status": 102,
  "message": "Required parameters are missing",
  "errors": {
    "amount": ["The amount must be greater than 0."]
  }
}
```

### Invalid Payment Method
```json
{
  "status": 102,
  "message": "Required parameters are missing",
  "errors": {
    "payment_method": ["The selected payment method is invalid."]
  }
}
```

### Server Error
```json
{
  "status": 500,
  "message": "An error occurred while creating booking deposit"
}
```

## Workflow Examples

### Complete Deposit Workflow
1. **Create deposit**:
   ```bash
   POST /api/booking-deposits/deposits
   {
     "booking_id": "BK001",
     "guest_name": "John Smith",
     "amount": 50000,
     "payment_method": "cash",
     "description": "Initial deposit",
     "received_by": 5,
     "total_amount": 500000
   }
   ```

2. **Allocate deposit** (when ready):
   ```bash
   PUT /api/booking-deposits/deposits/1/allocate
   {
     "allocated_by": 3,
     "notes": "Deposit allocated to room 101"
   }
   ```

3. **Update deposit** (if needed):
   ```bash
   PUT /api/booking-deposits/deposits/1
   {
     "amount": 75000,
     "description": "Updated deposit amount"
   }
   ```

### Get Deposits by Date Range
```bash
GET /api/booking-deposits/deposits?start_date=2024-03-20&end_date=2024-03-25
```

### Get Deposits by Status
```bash
GET /api/booking-deposits/deposits?status=pending
```

### Get Deposits by Payment Method
```bash
GET /api/booking-deposits/deposits?payment_method=cash
```

### Generate Statistics:
```bash
GET /api/booking-deposits/deposits/statistics?start_date=2024-03-20&end_date=2024-03-25
```

## Notes

- **Date Range Support**: All endpoints support date range filtering for better data management
- **Currency**: All amounts are in Tanzanian Shillings (TZS)
- **Audit Trail**: All deposit activities are logged with timestamps and user information
- **Validation**: Amounts must be positive numbers, payment methods must be valid
- **Allocation**: Only pending deposits can be allocated
- **Search**: Supports searching by booking ID, guest name, and description
- **Performance**: Reports are cached for 15 minutes to improve performance
- **Security**: All endpoints require authentication and proper authorization
- **Duplicate Prevention**: Multiple deposits can be created for the same booking
- **Status Tracking**: Clear separation between received and allocated states 