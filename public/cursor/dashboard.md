# Dashboard API Documentation

## Base URL
`api/dashboard`

## Endpoints

### Get Room Status Overview
- **URL**: `/room-status`
- **Method**: `GET`
- **Description**: Retrieves room status overview for a specific date
- **Query Parameters**:
  - `date` (required): Date in YYYY-MM-DD format
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room status retrieved successfully",
    "data": {
      "total": 50,
      "stats": {
        "available": 20,
        "occupied": 15,
        "booked": 8,
        "maintenance": 4,
        "cleaning": 3
      },
      "percentages": {
        "available": 40.0,
        "occupied": 30.0,
        "booked": 16.0,
        "maintenance": 8.0,
        "cleaning": 6.0
      }
    }
  }
  ```

### Get Room Type Statistics
- **URL**: `/room-type-stats`
- **Method**: `GET`
- **Description**: Retrieves occupancy statistics by room type for a specific date
- **Query Parameters**:
  - `date` (required): Date in YYYY-MM-DD format
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room type statistics retrieved successfully",
    "data": [
      {
        "type": "Standard",
        "total": 20,
        "occupied": 8,
        "booked": 4,
        "occupancyPercentage": 60.0
      },
      {
        "type": "Deluxe",
        "total": 15,
        "occupied": 5,
        "booked": 3,
        "occupancyPercentage": 53.3
      },
      {
        "type": "Suite",
        "total": 15,
        "occupied": 2,
        "booked": 1,
        "occupancyPercentage": 20.0
      }
    ]
  }
  ```

### Get Room List
- **URL**: `/rooms`
- **Method**: `GET`
- **Description**: Retrieves detailed room list with status and cleaning information
- **Query Parameters**:
  - `date` (required): Date in YYYY-MM-DD format
  - `status` (optional): Filter by status (available, occupied, booked, maintenance, cleaning)
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room list retrieved successfully",
    "data": [
      {
        "id": 1,
        "number": "101",
        "type": "Standard",
        "floor": "1st Floor",
        "status": "available",
        "cleaningStatus": false,
        "lastCleaned": "2024-03-15",
        "notes": "Near elevator"
      },
      {
        "id": 2,
        "number": "102",
        "type": "Standard",
        "floor": "1st Floor",
        "status": "occupied",
        "cleaningStatus": true,
        "lastCleaned": "2024-03-14",
        "notes": "Quiet room"
      }
    ]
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

### Invalid Date
```json
{
  "status": 201,
  "message": "Invalid date format. Use YYYY-MM-DD"
}
```

### Future Date Not Allowed
```json
{
  "status": 202,
  "message": "Cannot fetch data for future dates"
}
```

### Invalid Status Filter
```json
{
  "status": 203,
  "message": "Invalid status filter"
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

### General Error
```json
{
  "status": 404,
  "message": "An error occurred while processing your request"
}
```

## Status Codes
- `available`: Room is available for booking
- `occupied`: Room is currently occupied by a guest
- `booked`: Room is reserved for future dates
- `maintenance`: Room is under maintenance
- `cleaning`: Room is being cleaned

## Notes
1. All dates must be in YYYY-MM-DD format
2. Future dates are not allowed for data retrieval
3. The API returns real-time data for the specified date
4. Room status includes both occupancy and cleaning status
5. Statistics are calculated based on the total number of rooms in the system 