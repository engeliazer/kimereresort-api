# Room Status API Documentation

## Base URL
`api/room-status`

## Endpoints

### Get All Room Statuses
- **URL**: `/`
- **Method**: `GET`
- **Description**: Retrieves all room statuses
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room statuses retrieved successfully",
    "data": [
      {
        "id": 1,
        "name": "Available",
        "description": "Room is available for booking"
      }
    ]
  }
  ```

### Get Room Status by ID
- **URL**: `/:id`
- **Method**: `GET`
- **Description**: Retrieves a specific room status by ID
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room status retrieved successfully",
    "data": {
      "id": 1,
      "name": "Available",
      "description": "Room is available for booking"
    }
  }
  ```

### Create Room Status
- **URL**: `/`
- **Method**: `POST`
- **Description**: Creates a new room status
- **Request Body**:
  ```json
  {
    "name": "Maintenance",
    "description": "Room is under maintenance"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room status created successfully",
    "data": {
      "id": 2,
      "name": "Maintenance",
      "description": "Room is under maintenance"
    }
  }
  ```

### Update Room Status
- **URL**: `/:id`
- **Method**: `PUT`
- **Description**: Updates an existing room status
- **Request Body**:
  ```json
  {
    "description": "Updated maintenance description"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room status updated successfully",
    "data": {
      "id": 2,
      "name": "Maintenance",
      "description": "Updated maintenance description"
    }
  }
  ```

### Delete Room Status
- **URL**: `/:id`
- **Method**: `DELETE`
- **Description**: Deletes a room status
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room status deleted successfully"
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

### General Error
```json
{
  "status": 404,
  "message": "An error occurred while processing your request"
}
``` 