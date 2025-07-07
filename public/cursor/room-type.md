# Room Type API Documentation

## Base URL
`api/room-type`

## Endpoints

### Get All Room Types
- **URL**: `/`
- **Method**: `GET`
- **Description**: Retrieves all room types
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room types retrieved successfully",
    "data": [
      {
        "id": 1,
        "name": "Standard",
        "description": "Standard room with basic amenities",
        "base_price": 100.00,
        "capacity": 2
      }
    ]
  }
  ```

### Get Room Type by ID
- **URL**: `/:id`
- **Method**: `GET`
- **Description**: Retrieves a specific room type by ID
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room type retrieved successfully",
    "data": {
      "id": 1,
      "name": "Standard",
      "description": "Standard room with basic amenities",
      "base_price": 100.00,
      "capacity": 2
    }
  }
  ```

### Create Room Type
- **URL**: `/`
- **Method**: `POST`
- **Description**: Creates a new room type
- **Request Body**:
  ```json
  {
    "name": "Deluxe",
    "description": "Deluxe room with premium amenities",
    "base_price": 200.00,
    "capacity": 2
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room type created successfully",
    "data": {
      "id": 2,
      "name": "Deluxe",
      "description": "Deluxe room with premium amenities",
      "base_price": 200.00,
      "capacity": 2
    }
  }
  ```

### Update Room Type
- **URL**: `/:id`
- **Method**: `PUT`
- **Description**: Updates an existing room type
- **Request Body**:
  ```json
  {
    "base_price": 250.00,
    "description": "Updated deluxe room description"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room type updated successfully",
    "data": {
      "id": 2,
      "name": "Deluxe",
      "description": "Updated deluxe room description",
      "base_price": 250.00,
      "capacity": 2
    }
  }
  ```

### Delete Room Type
- **URL**: `/:id`
- **Method**: `DELETE`
- **Description**: Deletes a room type
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room type deleted successfully"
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