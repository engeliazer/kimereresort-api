# Room Status Management API Documentation

## Base URL
`api/room-status`

## Authentication
All endpoints require authentication using `auth:sanctum` middleware.

## Endpoints

### 1. Update Room Status
**Mark a room for cleaning or maintenance**

- **URL**: `/update`
- **Method**: `POST`
- **Description**: Updates room status to cleaning or maintenance. Used by receptionist and housekeeper.
- **Request Body**:
  ```json
  {
    "room_id": 1,
    "status": "cleaning",
    "comments": "Guest checked out, room needs cleaning"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room status updated to cleaning successfully",
    "data": {
      "room_id": 1,
      "room_number": "101",
      "status": "cleaning",
      "comments": "Guest checked out, room needs cleaning"
    }
  }
  ```

### 2. Get Rooms for Cleaning
**Retrieve all rooms marked for cleaning**

- **URL**: `/cleaning`
- **Method**: `GET`
- **Description**: Gets all rooms currently marked for cleaning. Used by housekeeper.
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Rooms for cleaning retrieved successfully",
    "data": [
      {
        "id": 1,
        "room_number": "101",
        "room_type": "Standard",
        "floor": 1,
        "status": "cleaning",
        "notes": "Guest checked out, room needs cleaning",
        "marked_for_cleaning_at": "2024-01-15 10:30:00"
      }
    ]
  }
  ```

### 3. Complete Cleaning
**Mark cleaning as completed**

- **URL**: `/complete-cleaning`
- **Method**: `POST`
- **Description**: Marks room cleaning as completed and sets status back to available. Used by housekeeper.
- **Request Body**:
  ```json
  {
    "room_id": 1,
    "comments": "Room cleaned and ready for guests"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room cleaning completed successfully",
    "data": {
      "room_id": 1,
      "room_number": "101",
      "status": "available",
      "comments": "Room cleaned and ready for guests"
    }
  }
  ```

### 4. Get Rooms Under Maintenance
**Retrieve all rooms under maintenance**

- **URL**: `/maintenance`
- **Method**: `GET`
- **Description**: Gets all rooms currently under maintenance. Used by maintenance staff.
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Rooms under maintenance retrieved successfully",
    "data": [
      {
        "id": 2,
        "room_number": "102",
        "room_type": "Deluxe",
        "floor": 1,
        "status": "maintenance",
        "notes": "AC unit needs repair",
        "marked_for_maintenance_at": "2024-01-15 09:00:00"
      }
    ]
  }
  ```

### 5. Complete Maintenance
**Mark maintenance as completed**

- **URL**: `/complete-maintenance`
- **Method**: `POST`
- **Description**: Marks room maintenance as completed and sets status back to available. Used by maintenance staff.
- **Request Body**:
  ```json
  {
    "room_id": 2,
    "comments": "AC unit repaired and tested"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room maintenance completed successfully",
    "data": {
      "room_id": 2,
      "room_number": "102",
      "status": "available",
      "comments": "AC unit repaired and tested"
    }
  }
  ```

## Error Responses

### Validation Error
```json
{
  "status": 102,
  "message": "Required parameters are missing",
  "errors": {
    "room_id": ["The room id field is required."],
    "status": ["The status must be one of: cleaning, maintenance."]
  }
}
```

### Room Not Found
```json
{
  "status": 404,
  "message": "Room not found"
}
```

### Invalid Status Change
```json
{
  "status": 400,
  "message": "Cannot mark occupied room for cleaning"
}
```

### Wrong Status for Completion
```json
{
  "status": 400,
  "message": "Room is not marked for cleaning"
}
```

### Server Error
```json
{
  "status": 500,
  "message": "An error occurred while updating room status"
}
```

## Workflow Examples

### Cleaning Workflow
1. **Receptionist marks room for cleaning**:
   ```bash
   POST /api/room-status/update
   {
     "room_id": 1,
     "status": "cleaning",
     "comments": "Guest checked out"
   }
   ```

2. **Housekeeper gets cleaning list**:
   ```bash
   GET /api/room-status/cleaning
   ```

3. **Housekeeper completes cleaning**:
   ```bash
   POST /api/room-status/complete-cleaning
   {
     "room_id": 1,
     "comments": "Room cleaned and sanitized"
   }
   ```

### Maintenance Workflow
1. **Receptionist marks room for maintenance**:
   ```bash
   POST /api/room-status/update
   {
     "room_id": 2,
     "status": "maintenance",
     "comments": "AC not working"
   }
   ```

2. **Maintenance staff gets maintenance list**:
   ```bash
   GET /api/room-status/maintenance
   ```

3. **Maintenance staff completes work**:
   ```bash
   POST /api/room-status/complete-maintenance
   {
     "room_id": 2,
     "comments": "AC unit replaced and tested"
   }
   ```

## Notes

- All status changes are logged in the `hm_room_status` table with timestamps and user information
- Rooms marked as `occupied` cannot be marked for cleaning or maintenance
- When cleaning or maintenance is completed, room status automatically changes to `available`
- All endpoints require authentication
- Comments are optional but recommended for tracking purposes 