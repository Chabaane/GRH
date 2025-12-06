#!/bin/bash

DOCKER_USERNAME="chabaanefawzi"
APP_NAME="projet-hr"
IMAGE_TAG="latest"

echo "Building Docker image..."
docker build -t $DOCKER_USERNAME/$APP_NAME:$IMAGE_TAG .

echo "Logging in to Docker Hub..."
docker login -u $DOCKER_USERNAME

echo "Pushing image to Docker Hub..."
docker push $DOCKER_USERNAME/$APP_NAME:$IMAGE_TAG

echo "✅ Image pushed successfully: $DOCKER_USERNAME/$APP_NAME:$IMAGE_TAG"