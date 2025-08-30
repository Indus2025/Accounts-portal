import { ComponentFixture, TestBed } from '@angular/core/testing';

import { PostexpenseComponent } from './postexpense.component';

describe('PostexpenseComponent', () => {
  let component: PostexpenseComponent;
  let fixture: ComponentFixture<PostexpenseComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ PostexpenseComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(PostexpenseComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
