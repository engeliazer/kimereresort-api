# Booking API Documentation

## Base URL
`api/booking`

## Endpoints

### Get All Bookings
- **URL**: `/`
- **Method**: `GET`
- **Description**: Retrieves all bookings
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Bookings retrieved successfully",
    "data": [
      {
        "id": 1,
        "room_id": 101,
        "guest_name": "John Doe",
        "phone": "+255123456789",
        "check_in": "2024-03-20",
        "check_out": "2024-03-25",
        "room_type": "Deluxe",
        "rate": 150000,
        "total_amount": 750000,
        "status": "confirmed"
      }
    ]
  }
  ```

### Get Booking by ID
- **URL**: `/:id`
- **Method**: `GET`
- **Description**: Retrieves a specific booking by ID
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Booking retrieved successfully",
    "data": {
      "id": 1,
      "room_id": 101,
      "guest_name": "John Doe",
      "phone": "+255123456789",
      "check_in": "2024-03-20",
      "check_out": "2024-03-25",
      "room_type": "Deluxe",
      "rate": 150000,
      "total_amount": 750000,
      "status": "confirmed"
    }
  }
  ```

### Create Booking
- **URL**: `/`
- **Method**: `POST`
- **Description**: Creates a new booking
- **Request Body**:
  ```json
  {
    "room_id": 101,
    "guest_name": "John Doe",
    "phone": "+255123456789",
    "check_in": "2024-03-20",
    "check_out": "2024-03-25",
    "rate": 150000
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Booking created successfully",
    "data": {
      "id": 1,
      "room_id": 101,
      "guest_name": "John Doe",
      "phone": "+255123456789",
      "check_in": "2024-03-20",
      "check_out": "2024-03-25",
      "room_type": "Deluxe",
      "rate": 150000,
      "total_amount": 750000,
      "status": "confirmed"
    }
  }
  ```

### Update Booking
- **URL**: `/:id`
- **Method**: `PUT`
- **Description**: Updates an existing booking. Cannot modify past dates.
- **Request Body**:
  ```json
  {
    "guest_name": "John Smith",
    "phone": "+255123456789",
    "check_out": "2024-03-26",
    "rate": 160000
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Booking updated successfully",
    "data": {
      "id": 1,
      "room_id": 101,
      "guest_name": "John Smith",
      "phone": "+255123456789",
      "check_in": "2024-03-20",
      "check_out": "2024-03-26",
      "room_type": "Deluxe",
      "rate": 160000,
      "total_amount": 960000,
      "status": "confirmed"
    }
  }
  ```

### Cancel Booking
- **URL**: `/cancel/:id`
- **Method**: `POST`
- **Description**: Cancels a booking. For active bookings, cancels remaining days.
- **Request Body**:
  ```json
  {
    "cancel_reason": "Guest request",
    "refund_amount": 300000
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Booking cancelled successfully",
    "data": {
      "id": 1,
      "status": "cancelled",
      "cancelled_at": "2024-03-22T10:00:00Z",
      "refund_amount": 300000
    }
  }
  ```

### Check-in Guest
- **URL**: `/check-in/:id`
- **Method**: `POST`
- **Description**: Checks in a guest for a booking
- **Request Body**:
  ```json
  {
    "notes": "Early check-in requested"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Guest checked in successfully",
    "data": {
      "id": 1,
      "check_in_time": "2024-03-20T14:00:00Z",
      "status": "checked_in"
    }
  }
  ```

### Check-out Guest
- **URL**: `/check-out/:id`
- **Method**: `POST`
- **Description**: Checks out a guest from a booking
- **Request Body**:
  ```json
  {
    "notes": "Late check-out granted"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Guest checked out successfully",
    "data": {
      "id": 1,
      "check_out_time": "2024-03-25T12:00:00Z",
      "status": "checked_out"
    }
  }
  ```

### Extend Booking
- **URL**: `/extend`
- **Method**: `POST`
- **Description**: Extends an existing booking with new dates and optional rate changes
- **Request Body**:
  ```json
  {
    "booking_id": 1,
    "room_id": 101,
    "extend_start_date": "2024-03-25",
    "extend_end_date": "2024-03-30",
    "rate": 160000,
    "discount": 10,
    "base_rate": 180000
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Booking extended successfully",
    "data": {
      "id": 1,
      "room_id": 101,
      "guest_name": "John Doe",
      "phone": "+255123456789",
      "original_check_in": "2024-03-20",
      "original_check_out": "2024-03-25",
      "new_check_out": "2024-03-30",
      "room_type": "Deluxe",
      "original_rate": 150000,
      "new_rate": 160000,
      "base_rate": 180000,
      "discount": 10,
      "total_amount": 800000,
      "status": "confirmed"
    }
  }
  ```

## Error Responses

### Authentication Error
```json
{
  "status": 0,
  "message": "Authentication failed"
}
```

### Required Parameters Missing
```json
{
  "status": 102,
  "message": "Required parameters are missing"
}
```

### Restricted Access
```json
{
  "status": 104,
  "message": "Access restricted"
}
```

### Invalid Date Range
```json
{
  "status": 105,
  "message": "Cannot modify past dates"
}
```

### Booking Already Ended
```json
{
  "status": 106,
  "message": "Cannot modify ended booking"
}
```

### General Error
```json
{
  "status": 404,
  "message": "An error occurred while processing your request"
}
``` 